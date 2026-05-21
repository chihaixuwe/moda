<?php

namespace App\AI\Graph;

class Neo4jManager
{
    protected string $endpoint;
    protected string $username;
    protected string $password;
    protected array $options;

    public function __construct(string $endpoint, string $username, string $password, array $options = [])
    {
        $this->endpoint = rtrim($endpoint, '/');
        $this->username = $username;
        $this->password = $password;
        $this->options = $options;
    }

    public function getConnectionInfo(): array
    {
        return [
            'endpoint' => $this->endpoint,
            'username' => $this->username,
            'options' => $this->options,
        ];
    }

    public function runQuery(string $cypher, array $parameters = []): array
    {
        if (empty($this->endpoint)) {
            return ['success' => false, 'message' => 'Neo4j endpoint not configured.', 'query' => $cypher];
        }

        $payload = json_encode(['statements' => [[
            'statement' => $cypher,
            'parameters' => $parameters,
        ]]]);

        $ch = curl_init("{$this->endpoint}/db/data/transaction/commit");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
        ]);
        curl_setopt($ch, CURLOPT_USERPWD, "{$this->username}:{$this->password}");
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            return ['success' => false, 'message' => $error, 'query' => $cypher];
        }

        $result = json_decode($response, true);

        return ['success' => true, 'result' => $result, 'query' => $cypher];
    }
}
