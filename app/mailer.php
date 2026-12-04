<?php
final class DrkSmtpMailer {
    private array $cfg;
    private $socket = null;
    private string $lastResponse = '';

    public function __construct(array $cfg) { $this->cfg = $cfg; }

    public function send(string $to, string $subject, string $body, bool $html = false): void {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Ungültige Empfängeradresse.');
        $host=trim((string)($this->cfg['host']??''));
        $port=(int)($this->cfg['port']??587);
        $enc=strtolower(trim((string)($this->cfg['encryption']??'tls')));
        $from=trim((string)($this->cfg['from_email']??''));
        if ($host==='' || !filter_var($from,FILTER_VALIDATE_EMAIL)) throw new RuntimeException('SMTP-Server oder Absenderadresse fehlt.');
        $target=($enc==='ssl'?'ssl://':'').$host;
        $this->socket=@stream_socket_client($target.':'.$port,$errno,$errstr,15,STREAM_CLIENT_CONNECT);
        if(!$this->socket) throw new RuntimeException('SMTP-Verbindung fehlgeschlagen: '.$errstr.' ('.$errno.')');
        stream_set_timeout($this->socket,15);
        $this->expect([220]);
        $ehlo=$_SERVER['SERVER_NAME']??'localhost';
        $this->command('EHLO '.$ehlo,[250]);
        if($enc==='tls'){
            $this->command('STARTTLS',[220]);
            if(!stream_socket_enable_crypto($this->socket,true,STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('TLS-Verschlüsselung konnte nicht aktiviert werden.');
            $this->command('EHLO '.$ehlo,[250]);
        }
        $user=(string)($this->cfg['username']??'');$pass=(string)($this->cfg['password']??'');
        if($user!==''){
            $this->command('AUTH LOGIN',[334]);
            $this->command(base64_encode($user),[334]);
            $this->command(base64_encode($pass),[235]);
        }
        $this->command('MAIL FROM:<'.$from.'>',[250]);
        $this->command('RCPT TO:<'.$to.'>',[250,251]);
        $this->command('DATA',[354]);
        $fromName=$this->encodeHeader((string)($this->cfg['from_name']??'DRK Arbeitsnachweis'));
        $headers=[
            'Date: '.date(DATE_RFC2822),
            'From: '.$fromName.' <'.$from.'>',
            'To: <'.$to.'>',
            'Subject: '.$this->encodeHeader($subject),
            'MIME-Version: 1.0',
            'Content-Type: '.($html?'text/html':'text/plain').'; charset=UTF-8',
            'Content-Transfer-Encoding: quoted-printable',
            'Message-ID: <'.bin2hex(random_bytes(12)).'@'.preg_replace('/[^a-z0-9.-]/i','',$ehlo).'>',
        ];
        $payload=implode("\r\n",$headers)."\r\n\r\n".quoted_printable_encode($body);
        $payload=preg_replace('/(?m)^\./','..',$payload);
        fwrite($this->socket,$payload."\r\n.\r\n");
        $this->expect([250]);
        $this->command('QUIT',[221]);
        fclose($this->socket);$this->socket=null;
    }
    private function command(string $cmd,array $codes): void { fwrite($this->socket,$cmd."\r\n");$this->expect($codes); }
    private function expect(array $codes): void {
        $response='';
        while(($line=fgets($this->socket,515))!==false){$response.=$line;if(strlen($line)<4||$line[3]!=='-')break;}
        $this->lastResponse=trim($response);$code=(int)substr($response,0,3);
        if(!in_array($code,$codes,true)) throw new RuntimeException('SMTP-Fehler: '.$this->lastResponse);
    }
    private function encodeHeader(string $value): string { return '=?UTF-8?B?'.base64_encode($value).'?='; }
}
