<?php

namespace App\Services;

use \Exception;

class PythonAdapter {

    protected string $AdapterPath;
    protected string $TmpFolder;
    protected array $Data;

    public function __construct(string $Adapter) {

        if(empty($Adapter))
            throw new Exception("Adapter cannot be empty!");

        $this->AdapterPath = $_SERVER['PROJECT_ROOT'].'/adapters/'.$Adapter.'.py';
        $this->TmpFolder = '/tmp/';

    }

    public function fetch() : array {

        $FilePath = $this->TmpFolder.uniqid().'.json';
        file_put_contents($FilePath, json_encode($this->Data));

        $Command = 'python3 '.$this->AdapterPath.' '.$FilePath;
        $Output = [];
        $ResultCode = 0;
        exec($Command, $Output, $ResultCode);
        unlink($FilePath);

        if(!empty($ResultCode)){

            $ExceptionString = "$ResultCode - ";

            foreach($Output as $Line){
                $ExceptionString .= "$Line ";
            }

            $ExceptionString = substr($ExceptionString, 0, -1);
            $ExceptionString .= "!";

            throw new Exception($ExceptionString);
        }

        return json_decode($Output[0], true);

    }

}