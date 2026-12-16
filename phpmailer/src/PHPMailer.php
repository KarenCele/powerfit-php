<?php
namespace PHPMailer\PHPMailer;

class PHPMailer
{
    const VERSION = '6.9.1';
    const ENCRYPTION_STARTTLS = 'tls';
    const ENCRYPTION_SMTPS = 'ssl';
    const CRLF = "\r\n";

    public $Priority;
    public $CharSet = 'iso-8859-1';
    public $ContentType = 'text/plain';
    public $Encoding = '8bit';
    public $ErrorInfo = '';
    public $From = 'root@localhost';
    public $FromName = 'Root User';
    public $Sender = '';
    public $Subject = '';
    public $Body = '';
    public $AltBody = '';
    public $Hostname = '';
    public $Mailer = 'mail';
    public $Host = 'localhost';
    public $Port = 25;
    public $SMTPSecure = '';
    public $SMTPAuth = false;
    public $Username = '';
    public $Password = '';
    public $Timeout = 300;
    public $exceptions = false;

    protected $to = [];
    protected $attachments = [];
    protected $smtp;
    protected $lastMessageID = '';

    public function __construct($exceptions = null)
    {
        if (null !== $exceptions) {
            $this->exceptions = (bool)$exceptions;
        }
    }

    public function isSMTP()
    {
        $this->Mailer = 'smtp';
    }

    public function isHTML($isHtml = true)
    {
        $this->ContentType = $isHtml ? 'text/html' : 'text/plain';
    }

    public function setFrom($address, $name = '', $auto = true)
    {
        $this->From = trim($address);
        $this->FromName = trim($name);
        if ($auto && empty($this->Sender)) {
            $this->Sender = $this->From;
        }
        return true;
    }

    public function addAddress($address, $name = '')
    {
        $this->to[] = [trim($address), trim($name)];
        return true;
    }

    public function addEmbeddedImage($path, $cid, $name = '', $encoding = 'base64', $type = '')
    {
        if (!file_exists($path)) {
            return false;
        }
        $filename = $name ?: basename($path);
        if (empty($type)) {
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $type = match ($ext) {
                'jpg', 'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
                'webp' => 'image/webp',
                default => 'application/octet-stream',
            };
        }
        $this->attachments[] = [
            'path' => $path,
            'cid' => $cid,
            'name' => $filename,
            'encoding' => $encoding,
            'type' => $type,
        ];
        return true;
    }

    public function send()
    {
        try {
            if ($this->Mailer === 'smtp') {
                return $this->smtpSend();
            }
            $this->setError('Solo se soporta envío SMTP.');
            return false;
        } catch (Exception $exc) {
            $this->setError($exc->getMessage());
            if ($this->exceptions) {
                throw $exc;
            }
            return false;
        }
    }

    protected function smtpSend()
    {
        if (empty($this->to)) {
            throw new Exception('Debe indicar al menos un destinatario.');
        }

        $this->smtp = new SMTP();
        $host = $this->Host;
        $port = (int)$this->Port;
        $options = [];

        if ($this->SMTPSecure === self::ENCRYPTION_SMTPS) {
            $host = 'ssl://' . $host;
        }

        if (!$this->smtp->connect($host, $port, $this->Timeout, $options)) {
            $err = $this->smtp->getError();
            throw new Exception('SMTP connect failed: ' . ($err['error'] ?? '') . ' ' . ($err['detail'] ?? ''));
        }

        $helloHost = $this->Hostname ?: ($_SERVER['SERVER_NAME'] ?? 'localhost');
        if (!$this->smtp->hello($helloHost)) {
            $err = $this->smtp->getError();
            throw new Exception('SMTP EHLO/HELO failed: ' . ($err['detail'] ?? $err['error'] ?? ''));
        }

        if ($this->SMTPSecure === self::ENCRYPTION_STARTTLS) {
            if (!$this->smtp->startTLS()) {
                $err = $this->smtp->getError();
                throw new Exception('STARTTLS failed: ' . ($err['detail'] ?? $err['error'] ?? ''));
            }
            if (!$this->smtp->hello($helloHost)) {
                $err = $this->smtp->getError();
                throw new Exception('EHLO after STARTTLS failed: ' . ($err['detail'] ?? $err['error'] ?? ''));
            }
        }

        if ($this->SMTPAuth) {
            if (!$this->smtp->authenticate($this->Username, $this->Password)) {
                $err = $this->smtp->getError();
                throw new Exception('SMTP AUTH failed: ' . ($err['detail'] ?? $err['error'] ?? ''));
            }
        }

        $sender = $this->Sender ?: $this->From;
        if (!$this->smtp->mail($sender)) {
            $err = $this->smtp->getError();
            throw new Exception('MAIL FROM failed: ' . ($err['detail'] ?? $err['error'] ?? ''));
        }

        foreach ($this->to as [$addr, $_]) {
            if (!$this->smtp->recipient($addr)) {
                $err = $this->smtp->getError();
                throw new Exception('RCPT TO failed for ' . $addr . ': ' . ($err['detail'] ?? $err['error'] ?? ''));
            }
        }

        $message = $this->createMessage();
        if (!$this->smtp->data($message)) {
            $err = $this->smtp->getError();
            throw new Exception('DATA failed: ' . ($err['detail'] ?? $err['error'] ?? ''));
        }

        $this->smtp->quit(true);
        return true;
    }

    protected function encodeHeader($str)
    {
        if (preg_match('/[^\x20-\x7E]/', $str)) {
            return '=?' . $this->CharSet . '?B?' . base64_encode($str) . '?=';
        }
        return $str;
    }

    protected function formatAddress($addr, $name)
    {
        $addr = trim($addr);
        $name = trim($name);
        if ($name === '') {
            return '<' . $addr . '>';
        }
        return $this->encodeHeader($name) . ' <' . $addr . '>';
    }

    protected function createMessage()
    {
        $this->lastMessageID = sprintf('<%s.%s@%s>', uniqid('', true), time(), $_SERVER['SERVER_NAME'] ?? 'localhost');
        $toHeader = [];
        foreach ($this->to as [$addr, $name]) {
            $toHeader[] = $this->formatAddress($addr, $name);
        }

        $headers = [
            'Date: ' . date('r'),
            'To: ' . implode(', ', $toHeader),
            'From: ' . $this->formatAddress($this->From, $this->FromName),
            'Subject: ' . $this->encodeHeader($this->Subject),
            'Message-ID: ' . $this->lastMessageID,
            'MIME-Version: 1.0',
        ];

        if (!empty($this->attachments)) {
            $relatedBoundary = 'pf_rel_' . md5(uniqid('', true));
            $altBoundary = 'pf_alt_' . md5(uniqid('', true));
            $headers[] = 'Content-Type: multipart/related; boundary="' . $relatedBoundary . '"';

            $body = "--{$relatedBoundary}\r\n";
            $body .= "Content-Type: multipart/alternative; boundary=\"{$altBoundary}\"\r\n\r\n";

            if ($this->AltBody !== '') {
                $body .= "--{$altBoundary}\r\n";
                $body .= "Content-Type: text/plain; charset={$this->CharSet}\r\n";
                $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
                $body .= chunk_split(base64_encode($this->AltBody)) . "\r\n";
            }

            $body .= "--{$altBoundary}\r\n";
            $body .= "Content-Type: text/html; charset={$this->CharSet}\r\n";
            $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $body .= chunk_split(base64_encode($this->Body)) . "\r\n";
            $body .= "--{$altBoundary}--\r\n";

            foreach ($this->attachments as $att) {
                $content = @file_get_contents($att['path']);
                if ($content === false) {
                    continue;
                }
                $body .= "--{$relatedBoundary}\r\n";
                $body .= "Content-Type: {$att['type']}; name=\"{$att['name']}\"\r\n";
                $body .= "Content-Transfer-Encoding: base64\r\n";
                $body .= "Content-ID: <{$att['cid']}>\r\n";
                $body .= "Content-Disposition: inline; filename=\"{$att['name']}\"\r\n\r\n";
                $body .= chunk_split(base64_encode($content)) . "\r\n";
            }

            $body .= "--{$relatedBoundary}--\r\n";
        } else {
            $headers[] = 'Content-Type: ' . $this->ContentType . '; charset=' . $this->CharSet;
            $headers[] = 'Content-Transfer-Encoding: base64';
            $body = chunk_split(base64_encode($this->Body));
        }

        return implode("\r\n", $headers) . "\r\n\r\n" . $body;
    }

    protected function setError($msg)
    {
        $this->ErrorInfo = $msg;
    }
}