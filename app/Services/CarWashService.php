<?php

namespace App\Services;

use Exception;
use Web3\Utils;

class CarWashService
{
    public function __construct(
        protected EvmService $evm
    ) {
        $this->address = strtolower(env('CONTRACT_ADDRESS'));
        $this->abi     = file_get_contents(storage_path('abi/CarWash.json'));
        $this->contract = $this->evm->contract($this->abi, $this->address);
    }

    protected string $address;
    protected string $abi;
    protected $contract;

    public function washPriceWei(): string
    {
        $out = null;
        $this->contract->call('WASH_PRICE', function ($err, $res) use (&$out) {
            if ($err) throw new Exception($err->getMessage());
            $out = $res[0]->toString();
        });
        return $out ?? '';
    }

    public function totalWashes(): string
    {
        $out = null;
        $this->contract->call('totalWashes', function ($err, $res) use (&$out) {
            if ($err) throw new Exception($err->getMessage());
            $out = $res[0]->toString();
        });
        return $out ?? '';
        
    }

    private function bnToInt($bn): int
{
    if (is_object($bn) && method_exists($bn, 'toString')) {
        return (int) $bn->toString();
    }
    if (is_numeric($bn)) {
        return (int) $bn;
    }
    return 0;
}


    public function getWashes(int|string $offset, int|string $limit): array
    {
        $customers = $timestamps = [];

        $this->contract->call('getWashes', $offset, $limit, function ($err, $res) use (&$customers, &$timestamps) {
            if ($err) throw new \Exception($err->getMessage());

            $cust = $res['customers']  ?? ($res[0] ?? []);
            $ts   = $res['timestamps'] ?? ($res[1] ?? []);

            $customers = array_map('strtolower', $cust);
            $timestamps = array_map(function ($bn) {
                return $this->bnToInt($bn);
            }, $ts);
        });

        $rows = [];
        $len  = count($customers);
        for ($i = 0; $i < $len; $i++) {
            $rows[] = [
                'customer'   => $customers[$i],
                'timestamp'  => $timestamps[$i] ?? 0,
                'index'      => $offset + $i,
            ];
        }

        return ['offset' => $offset, 'limit' => $limit, 'rows' => $rows];
    }

    public function getWashesByAddress(string $user, int|string $offset, int|string $limit): array
    {
        $user = strtolower($user);
    $customers = $timestamps = [];

    $this->contract->call('getWashesByAddress', $user, $offset, $limit, function($err, $res) use (&$customers, &$timestamps) {
        if ($err) throw new \Exception($err->getMessage());

        $cust = $res['customers']  ?? ($res[0] ?? []);
        $ts   = $res['timestamps'] ?? ($res[1] ?? []);

        $customers = array_map('strtolower', $cust);
        $timestamps = array_map(function($bn) {
            return $this->bnToInt($bn);
        }, $ts);
    });

    $rows = [];
    $len  = count($customers);
    for ($i = 0; $i < $len; $i++) {
        $rows[] = [
            'customer'  => $customers[$i],
            'timestamp' => $timestamps[$i] ?? 0,
        ];
    }

    return ['address'=>$user, 'offset'=>$offset, 'limit'=>$limit, 'rows'=>$rows];
    }


    public function wash(string $from): string
    {

        $balance = $this->evm->getBalanceWei($from);

        $valueWei = $this->washPriceWei();
        $valueHex  = EvmService::qhex($valueWei);

        $data = $this->contract->getData('wash') ?? throw new Exception('Contract method wash() not found');
        $data = EvmService::ensure0x($data);


        $nonce    = $this->evm->getNonce($from);
        $gasPrice = $this->evm->gasPriceWei();



        $gasLimitDec = $this->evm->estimateGas([
            'from' => strtolower($from),
            'to'   => $this->address,
            'value' => $valueHex,
            'data' => $data
        ]);

        $tx = [
            'nonce'    => EvmService::qhex($nonce),
            'from'     => strtolower($from),
            'to'       => $this->address,
            'value'    => $valueHex,
            'gas'      => EvmService::qhex($gasLimitDec),
            'gasPrice' => EvmService::qhex($gasPrice),
            'data'     => $data,
        ];

        return $this->evm->signAndSend($tx);
    }

    public function getWashedLogs(int|string $fromBlock, int|string $toBlock = 'latest'): array
    {
        $topic0 = '0x' . \kornrunner\Keccak::hash('Washed(address,uint256,uint256,uint64)', 256);

        $filter = [
            'fromBlock' => is_numeric($fromBlock) ? Utils::toHex($fromBlock, true) : $fromBlock,
            'toBlock'   => is_numeric($toBlock)   ? Utils::toHex($toBlock, true)   : $toBlock,
            'address'   => $this->address,
            'topics'    => [$topic0]
        ];
        $logs = $this->evm->rpc('eth_getLogs', [$filter]);

        $out = [];
        foreach ($logs as $log) {
            $customer = '0x' . substr($log['topics'][1], 26); 
            $washId   = hexdec($log['topics'][2]);
            $data     = $log['data']; 

            $amountWeiHex = '0x' . substr($data, 2, 64);
            $atHex        = '0x' . substr($data, 2 + 64, 64);

            $out[] = [
                'blockNumber' => hexdec($log['blockNumber']),
                'txHash'      => $log['transactionHash'],
                'customer'    => strtolower($customer),
                'washId'      => (int)$washId,
                'amountWei'   => EvmService::toHexDec($amountWeiHex),
                'at'          => (int) EvmService::toHexDec($atHex),
            ];
        }
        return $out;
    }
}
