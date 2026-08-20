<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class MarketDataController extends Controller
{
    public function fetchChain(Request $request)
    {
        $sym = $request->query('symbol');
        $expDate = $request->query('expDate');
        $apiKey = config('services.polygon.api_key');

        $optionTicker = $sym === 'SPX' ? 'I:SPX' : $sym;
        $base = "https://api.polygon.io/v3/snapshot/options/{$optionTicker}";

        $calls = $this->fetchContractType($base, $expDate, 'call', $apiKey);
        $puts = $this->fetchContractType($base, $expDate, 'put', $apiKey);

        return response()->json([
            'calls' => $calls,
            'puts'  => $puts
        ]);
    }

    private function fetchContractType($base, $expDate, $type, $apiKey)
    {
        $results = [];
        $url = "{$base}?expiration_date={$expDate}&limit=250&contract_type={$type}&apiKey={$apiKey}";
        $pg = 0;

        // Vòng lặp lấy data 6 pages y hệt logic JS cũ
        while ($url && $pg < 6) {
            // Thêm timeout(10) để server PHP không bị treo nếu Polygon phản hồi quá lâu
            $response = Http::timeout(10)->get($url);
            
            if (!$response->successful()) break;

            $data = $response->json();
            if (!empty($data['results'])) {
                $results = array_merge($results, $data['results']);
            }

            $url = !empty($data['next_url']) ? $data['next_url'] . "&apiKey={$apiKey}" : null;
            $pg++;
        }

        return $results;
    }

    public function fetchVwap(Request $request)
    {
        $sym = $request->query('symbol');
        $date = $request->query('date');
        $apiKey = config('services.polygon.api_key');

        $ticker = $sym === 'SPX' ? 'I:SPX' : $sym;
        $url = "https://api.polygon.io/v2/aggs/ticker/{$ticker}/range/1/minute/{$date}/{$date}?adjusted=true&sort=asc&limit=1000&apiKey={$apiKey}";

        // Thêm timeout(10) bảo vệ server
        $response = Http::timeout(10)->get($url);

        if (!$response->successful()) {
            return response()->json(['error' => "VWAP $sym failed"], $response->status());
        }

        return response()->json($response->json());
    }

    public function fetchSpySnapshot() 
    {
        $apiKey = config('services.polygon.api_key');
        $response = Http::timeout(10)->get("https://api.polygon.io/v2/snapshot/locale/us/markets/stocks/tickers/SPY?apiKey={$apiKey}");
        return response()->json($response->json());
    }

    public function fetchSpyPrev() 
    {
        $apiKey = config('services.polygon.api_key');
        $response = Http::timeout(10)->get("https://api.polygon.io/v2/aggs/ticker/SPY/prev?adjusted=true&apiKey={$apiKey}");
        return response()->json($response->json());
    }

    public function fetchSpyChain(Request $request) 
    {
        $expDate = $request->query('expiration_date');
        $apiKey = config('services.polygon.api_key'); 
        
        $url = "https://api.polygon.io/v3/snapshot/options/SPY?expiration_date={$expDate}&limit=250&apiKey={$apiKey}";
        $results = [];

        // Gom toàn bộ data các trang lại để trả về 1 lần
        while ($url) {
            $response = Http::timeout(15)->get($url);
            if (!$response->successful()) break;
            
            $data = $response->json();
            if (!empty($data['results'])) {
                $results = array_merge($results, $data['results']);
            }
            $url = !empty($data['next_url']) ? $data['next_url'] . "&apiKey={$apiKey}" : null;
        }

        return response()->json(['results' => $results]);
    }

    public function fetchSpyCandles(Request $request) 
    {
        $start = $request->query('start');
        $end = $request->query('end');
        $apiKey = config('services.polygon.api_key');
        $url = "https://api.polygon.io/v2/aggs/ticker/SPY/range/1/minute/{$start}/{$end}?adjusted=true&sort=asc&limit=50000&apiKey={$apiKey}";
        
        $response = Http::timeout(15)->get($url);
        return response()->json($response->json());
    }
}