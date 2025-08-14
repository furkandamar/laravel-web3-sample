<?php

namespace App\Services;

use Web3\Web3;
use Web3\Contract;
use Web3\Utils;
use Web3p\EthereumTx\Transaction as EthTx;
use Exception;

class EvmService
{
    protected Web3 $web3;
    protected string $rpcUrl;
    protected int $chainId;
    protected ?string $privateKey;

    public function __construct()
    {
        $this->rpcUrl     = config('services.eth.rpc_url');
        $this->chainId    = (int) config('services.eth.chain_id', 1);
        $this->privateKey = env('ETH_PRIVATE_KEY') ?: null;
        $this->web3       = new Web3($this->rpcUrl);
    }

    public function contract(string $abiJson, string $address): Contract
    {
        $c = new Contract($this->web3->provider, $abiJson);
        $c->at($address);
        return $c;
    }

    public function rpc(string $method, array $params = [])
    {
        $ch = curl_init($this->rpcUrl);
        $payload = json_encode(['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params]);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 30,
        ]);
        $out = curl_exec($ch);
        if ($out === false) throw new Exception('RPC error: ' . curl_error($ch));
        $res = json_decode($out, true);
        if (isset($res['error'])) throw new Exception('RPC error: ' . $res['error']['message']);
        return $res['result'];
    }

    public function getNonce(string $address): string
    {
        $hex = $this->rpc('eth_getTransactionCount', [strtolower($address), 'pending']);
        return Utils::toBn($hex)->toString();
    }

    public function gasPriceWei(): string
    {
        $hex = $this->rpc('eth_gasPrice', []);
        return Utils::toBn($hex)->toString();
    }

    public function estimateGas(array $call): string
    {
        $hex = $this->rpc('eth_estimateGas', [$call]);
        return Utils::toBn($hex)->toString();
    }

    public function sendRaw(string $rawHex): string
    {
        return $this->rpc('eth_sendRawTransaction', [$rawHex]);
    }

    public function signAndSend(array $tx): string
    {
        if (!$this->privateKey) throw new Exception('Private key not configured');

        $tx['chainId'] = $this->chainId;
        $tx = array_filter($tx, fn($v) => !is_null($v));

        $signed = '0x' . (new EthTx($tx))->sign($this->privateKey);
        return $this->sendRaw($signed);
    }

    public static function toQuantityHex(string $dec): string
    {
        $hex = Utils::toHex(Utils::toBn($dec), false);
        $hex = ltrim($hex, '0');
        if ($hex === '') $hex = '0';
        return '0x' . $hex;
    }

    public static function qhex(string|int $dec): string
    {
        $bn  = Utils::toBn((string)$dec);
        $hex = Utils::toHex($bn, false);
        $hex = ltrim($hex, '0');
        if ($hex === '') $hex = '0';
        return '0x' . strtolower($hex);
    }


    public static function ensure0x(string $hex): string
    {
        return str_starts_with($hex, '0x') ? strtolower($hex) : '0x' . strtolower($hex);
    }

    public static function toHexDec(string $hex): string
    {
        return Utils::toBn($hex)->toString();
    }
    public static function decToHex(string $dec): string
    {
        return '0x' . Utils::toHex(Utils::toBn($dec), true);
    }
    public function getBalanceWei(string $address): string
    {
        $hex = $this->rpc('eth_getBalance', [strtolower($address), 'latest']);
        return \Web3\Utils::toBn($hex)->toString();
    }
}
