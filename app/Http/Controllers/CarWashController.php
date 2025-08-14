<?php

namespace App\Http\Controllers;

use App\Services\CarWashService;
use Illuminate\Http\Request;
use Exception;

class CarWashController extends Controller
{
    public function __construct(protected CarWashService $svc) {}

    public function price()
    {
        $wei = $this->svc->washPriceWei();
        // ETH olarak string (18 decimals)
        $eth = bcdiv($wei, bcpow('10','18'), 18);
        return response()->json([
            'priceWei' => $wei,
            'priceEth' => rtrim(rtrim($eth, '0'), '.'),
        ]);
    }

    public function total()
    {
        return response()->json(['total' => $this->svc->totalWashes()]);
    }

    public function washes(Request $r)
    {
        $offset = (int) $r->query('offset', 0);
        $limit  = (int) $r->query('limit',  20);

        try {
            $rows = $this->svc->getWashes($offset, $limit);
            return response()->json($rows);
        } catch (Exception $e) {
            return response()->json(['error'=>$e->getMessage()], 400);
        }
    }

    public function washesByAddress(string $address, Request $r)
    {
        $offset = (int) $r->query('offset', 0);
        $limit  = (int) $r->query('limit',  20);

        try {
            $rows = $this->svc->getWashesByAddress($address, $offset, $limit);
            return response()->json($rows);
        } catch (Exception $e) {
            return response()->json(['error'=>$e->getMessage()], 400);
        }
    }

    public function wash(Request $r)
    {
        $data = $r->validate([
            'from' => 'required|string|starts_with:0x|min:42|max:66',
        ]);

        try {
            $txHash = $this->svc->wash($data['from']);
            return response()->json(['txHash' => $txHash], 201);
        } catch (Exception $e) {
            return response()->json(['error'=>$e->getMessage()], 400);
        }
    }

    public function events(Request $r)
    {
        $fromBlock = $r->query('fromBlock', 0);
        $toBlock   = $r->query('toBlock', 'latest');

        try {
            $logs = $this->svc->getWashedLogs($fromBlock, $toBlock);
            return response()->json(['items' => $logs]);
        } catch (Exception $e) {
            return response()->json(['error'=>$e->getMessage()], 400);
        }
    }
}
