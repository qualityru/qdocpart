<?php

class SmsGate
{
    private const BASE_API_URL = "https://api.sms-gate.app/3rdparty/v1/";
    private const TOKEN_DIFF_TIME = 300;
    private const TTL = 3600;

    private string $login = "";
    private string $password = "";
    private string $token = "";
    private string $refresh_token = "";
    private int $expires = 0;
    private bool $tokenUpdated = false;

    public function __construct(
        string $login,
        string $password,
        string $token,
        string $refresh_token,
        int $expires
    ) {
        if ($login === '' || $password === '') {
            throw new InvalidArgumentException('Login and password cannot be empty');
        }

        $this->login = $login;
        $this->password = $password;
        $this->token = $token;
        $this->refresh_token = $refresh_token;
        $this->expires = $expires;
    }

    //---------------------------------------AUTH---------------------------------------
    public function isTokenUpdated(): bool {
        return $this->tokenUpdated;
    }

    public function ensureValidToken(): bool {
        if ($this->token === '') {
            return $this->generateToken();
        }
        if (!$this->checkTokenExpires()) {
            return $this->refresh_token !== '' 
                ? $this->refreshToken() 
                : $this->generateToken();
        }
        return true;
    }

    public function generateToken(): bool {
        $headers = [
            "Authorization: Basic " . base64_encode($this->login.":".$this->password),
        ];

        $postdata = json_encode(array(
            "scopes" => [
                "messages:send",
                "messages:list"
            ],
            "ttl" => self::TTL
        ));
        
        $generate_token = $this->curlRequest("auth/token", $headers, $postdata);

        return $this->applyTokenResponse($generate_token);;
    }

    public function checkTokenExpires(): bool {
        return $this->expires - time() >= self::TOKEN_DIFF_TIME && $this->token !== '';
    }

    public function refreshToken(): bool {
        if($this->refresh_token == "") {
            return false;
        }

        $headers = [
            "Authorization: Bearer " . $this->refresh_token,
        ];

        $postdata = json_encode(array(
            "scopes" => ["messages:send"],
            "ttl" => self::TTL
        ));

        $refresh_token = $this->curlRequest("auth/token/refresh", $headers, $postdata);
        
        return $this->applyTokenResponse($refresh_token);

    }

    private function applyTokenResponse(array $response): bool {
        if (empty($response['access_token']) || empty($response['refresh_token']) || empty($response['expires_at'])) {
            return false;
        }
        $this->token = $response['access_token'];
        $this->refresh_token = $response['refresh_token'];
        $this->expires = strtotime($response['expires_at']);
        $this->tokenUpdated = true;
        return true;
    }
    //---------------------------------------AUTH---------------------------------------

    //---------------------------------------MESSAGES---------------------------------------
    public function sendMessage(string $text, string $phone): bool {
        if($this->token == "") {
            return false;
        }

        $headers = [
            "Authorization: Bearer " . $this->token,
        ];

        $postdata = json_encode(array( 
            "textMessage" => array(
                "text" => $text
            ),
            "phoneNumbers" => array(
                $phone
            ),
            "ttl" => self::TTL,
        ));

        $send_message = $this->curlRequest("messages", $headers, $postdata);

        if(isset($send_message["state"]) && $send_message["state"] == "Pending") {
            return true;
        }
        
        return false;
    }
    //---------------------------------------MESSAGES---------------------------------------

    //---------------------------------------CURL---------------------------------------
    private function curlRequest(string $endpoint, array $headers, ?string $postdata = null): array {
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, self::BASE_API_URL . $endpoint);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($curl, CURLOPT_FOLLOWLOCATION, 1);
        curl_setopt($curl, CURLOPT_HEADER, 0);

        $base_headers = [
            'Content-Type: application/json'
        ];

        if(!empty($headers)){
            $headers = array_merge($base_headers, $headers);
        }

        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);

        if ($postdata !== null) {
            curl_setopt($curl, CURLOPT_POST, 1);
            curl_setopt($curl, CURLOPT_POSTFIELDS, $postdata);
        }

        $response = curl_exec($curl);
        curl_close($curl);

        if ($response === false) {
            return [];
        }

        return json_decode($response, true) ?? [];
    }
    //---------------------------------------CURL---------------------------------------

    public function getLogin(): string {
        return $this->login;
    }

    public function getPassword(): string {
        return $this->password;
    }

    public function getToken(): string {
        return $this->token;
    }

    public function getRefreshToken(): string {
        return $this->refresh_token;
    }

    public function getExpires(): int {
        return $this->expires;
    }
}
