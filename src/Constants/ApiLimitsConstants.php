<?php

namespace App\Constants;

class ApiLimitsConstants {

    private const ExchangeTradedAssetsPost = 2;
    private const FinancialInstitutionsGet = 5;


    public static function getExchangeTradedAssetsPost() : int {
        return self::ExchangeTradedAssetsPost;
    }

    public static function getFinancialInstitutionsGet() : int {
        return self::FinancialInstitutionsGet;
    }

}