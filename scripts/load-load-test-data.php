<?php

require dirname(__DIR__, 1).'/config.php';


try{

    $Command = 'php '.$_SERVER['PROJECT_ROOT'].'/scripts/load-financial-institutions.php '.$_SERVER['PROJECT_ROOT'].'/samples/common-information-financial-Institutions.json';

    $Output = [];
    $ResultCode = 0;
    exec($Command, $Output, $ResultCode);

    if(!empty($ResultCode))
        echo "Unable to load financial institutions!\n";
    else
        echo "Financial institutions loaded successfully!\n";

    echo "\n";

    foreach($Output as $Line){
        echo "$Line\n";
    }

    echo "\n";

    $Command = 'php '.$_SERVER['PROJECT_ROOT'].'/scripts/load-exchange-traded-assets.php '.$_SERVER['PROJECT_ROOT'].'/samples/common-information-exchange-traded-assets.json';

    $Output = [];
    $ResultCode = 0;
    exec($Command, $Output, $ResultCode);

    if(!empty($ResultCode))
        echo "Unable to load exchange traded assets!\n";
    else
        echo "Exchange traded assets loaded successfully!\n";

    echo "\n";

    foreach($Output as $Line){
        echo "$Line\n";
    }

    echo "\n";

    $Command = 'php '.$_SERVER['PROJECT_ROOT'].'/scripts/load-operations.php '.$_SERVER['PROJECT_ROOT'].'/samples/operations.csv 1';

    $Output = [];
    $ResultCode = 0;
    exec($Command, $Output, $ResultCode);

    if(!empty($ResultCode))
        echo "Unable to load exchange traded assets operations!\n";
    else
        echo "Exchange traded assets operations loaded successfully!\n";

    echo "\n";

    foreach($Output as $Line){
        echo "$Line\n";
    }

} catch (Exception $Exception) {

    echo $Exception->getMessage()."\n";

}