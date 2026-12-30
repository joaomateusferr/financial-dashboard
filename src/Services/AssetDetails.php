<?php

namespace App\Services;

use App\Services\PythonAdapter;
use \Exception;

final class AssetDetails extends PythonAdapter {

    public function __construct(array $Data = []) {

        parent::__construct('asset-details');

        if(empty($Data))
            throw new Exception("Data cannot be empty!");

        if (!is_array($Data) || !array_all($Data, fn($Value) => is_string($Value)))
            throw new Exception("Data must be an array of strings!");

        $this->Data = $Data;

    }

}