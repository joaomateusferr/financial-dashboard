<?php

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Services\ApiBase;
use App\Repositories\SessionRepository;
use App\Repositories\FinancialInstitutionsRepository;
use App\Helpers\DatabaseHelper;
use App\Constants\ApiLimitsConstants;

class FinancialInstitutionsController extends ApiBase {

    public function create(Request $Request, Response $Response) {

        $IsAdmin = SessionRepository::isAdmin($_COOKIE["sid"]);

        if(is_null($IsAdmin))
            return self::buildResponse($Response, ['Unable to fetch Session data!'], 500, true);

        if($IsAdmin === false)
            return self::buildResponse($Response, ['Unauthorized!'], 401, true);

        $Data = self::formatBody($Request->getBody()->getContents());

        if(empty($Data['Name']))
            return self::buildResponse($Response, ["Name is required!"], 400, true);

        if(!is_string($Data['Name']))
            return self::buildResponse($Response, ["Name must be a string!"], 400, true);

        DatabaseHelper::connect('common-information', 'common_information');

        $FinancialInstitutions = FinancialInstitutionsRepository::getByName([$Data['Name']], ['ID']);

        if(!empty($FinancialInstitutions))
            return self::buildResponse($Response, ["Financial institution already exists!"], 409, true);

        $Result = FinancialInstitutionsRepository::create($Data['Name']);

        if(empty($Result))
            return self::buildResponse($Response, ['Unable to create financial institution!'], 500, true);

        DatabaseHelper::disconnect('common-information');

        return self::buildResponse($Response, ['Financial institution created!']);

    }

    public function get(Request $Request, Response $Response) {

        $Data = self::formatBody($Request->getBody()->getContents());

        if(!isset($Data['Filter']))
            return self::buildResponse($Response, ["At least one filter is required!"], 400, true);

        if (!is_array($Data['Filter']) || !array_all($Data['Filter'], fn($Value) => is_string($Value)))
            return self::buildResponse($Response, ["The filter must be an array of strings!"], 400, true);

        if(count($Data['Filter']) > ApiLimitsConstants::getFinancialInstitutionsGet())
            return self::buildResponse($Response, ['Financial institutions limit per request is '.ApiLimitsConstants::getFinancialInstitutionsGet().'!'], 400, true);

        DatabaseHelper::connect('common-information', 'common_information');

        $Result = FinancialInstitutionsRepository::getByName($Data['Filter'], ['ID','Name']);

        if(is_null($Result))
            return self::buildResponse($Response, ['Unable to get financial institution!'], 500, true);

        DatabaseHelper::disconnect('common-information');

        return self::buildResponse($Response, $Result);


    }

    public function search(Request $Request, Response $Response) {

        $Data = self::formatBody($Request->getBody()->getContents());

        if(!isset($Data['Name']))
            return self::buildResponse($Response, ["Name is required!"], 400, true);

        DatabaseHelper::connect('common-information', 'common_information');

        $Result = FinancialInstitutionsRepository::searchByName($Data['Name'], ['ID','Name']);

        if(is_null($Result))
            return self::buildResponse($Response, ['Unable to get financial institution!'], 500, true);

        DatabaseHelper::disconnect('common-information');

        return self::buildResponse($Response, $Result);

    }

}