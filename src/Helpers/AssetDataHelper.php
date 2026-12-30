<?php

namespace App\Helpers;
use App\Services\AssetDetails;

class AssetDataHelper {

    public static function get(array $Assets) : array {

        $AssetDetails = new AssetDetails($Assets);
        $Details = $AssetDetails->fetch();

        if(empty($Details))
            return [];

        $Result = [];

        foreach($Details as $Ticker =>  $Data){

            $FullTicker = explode('.',$Ticker)[0];
            $Result[$FullTicker] = ['MarketPrice' => $Data['CurrentPrice'], 'AnnualPayment' => (float) array_sum($Data['DividendData'])];

        }

        return $Result;

    }

}