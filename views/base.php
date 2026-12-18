<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1024 1024'%3E%3Crect width='1024' height='1024' fill='%2308613F'/%3E%3Cpath fill='%23FFFFFF' fill-rule='evenodd' d='M 142,322 L 137,338 L 137,685 L 143,702 L 156,715 L 169,720 L 854,720 L 870,713 L 880,702 L 886,685 L 886,339 L 884,328 L 880,320 L 873,312 L 864,306 L 855,303 L 168,303 L 154,309 Z M 174,414 L 202,408 L 222,396 L 234,383 L 243,367 L 247,355 L 249,340 L 774,340 L 776,355 L 780,367 L 789,383 L 800,395 L 811,403 L 826,410 L 849,414 L 849,609 L 826,613 L 816,617 L 802,626 L 789,640 L 780,656 L 774,683 L 249,683 L 243,656 L 237,644 L 222,627 L 200,614 L 174,609 Z M 726,477 L 712,483 L 703,493 L 698,508 L 699,521 L 705,533 L 714,541 L 726,546 L 740,546 L 751,542 L 761,533 L 768,519 L 768,504 L 762,491 L 751,481 L 740,477 Z M 282,477 L 272,481 L 261,491 L 256,501 L 255,517 L 259,529 L 268,539 L 283,546 L 297,546 L 309,541 L 320,530 L 324,521 L 325,506 L 320,493 L 311,483 L 298,477 Z M 506,392 L 481,396 L 452,408 L 436,419 L 419,436 L 408,452 L 398,474 L 393,496 L 392,519 L 397,545 L 408,571 L 420,588 L 435,603 L 452,615 L 469,623 L 490,629 L 515,631 L 539,628 L 557,622 L 579,610 L 598,594 L 615,571 L 625,549 L 630,528 L 631,505 L 628,485 L 621,464 L 610,444 L 594,425 L 576,411 L 554,400 L 533,394 Z M 502,428 L 522,428 L 523,445 L 537,447 L 552,454 L 548,465 L 541,476 L 529,470 L 513,468 L 501,472 L 497,480 L 499,486 L 504,491 L 541,507 L 551,517 L 556,528 L 557,540 L 552,556 L 542,567 L 522,576 L 521,595 L 501,595 L 500,576 L 485,574 L 467,566 L 467,562 L 476,543 L 493,551 L 510,553 L 522,549 L 527,541 L 526,534 L 520,528 L 497,519 L 481,510 L 473,502 L 468,490 L 468,475 L 472,465 L 485,452 L 501,446 Z'/%3E%3C/svg%3E">

    <title>Financial Dashboard</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="/index.css">

</head>

<body>

    <div class="app">
        <?php echo $content; ?>
    </div>

    <script>

        function updateTheme() {
            document.documentElement.setAttribute('data-bs-theme', window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        }

        updateTheme();

        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', updateTheme);

    </script>

</body>

</html>
