from pathlib import Path
import json
from datetime import datetime
from datetime import timedelta
import yfinance as yf
import numpy as np
import sys

try:

    FilePath = sys.argv[1] if len(sys.argv) > 1 and sys.argv[1] else None

    if not FilePath :
        raise Exception("File path not specified!")

    FilePath = Path(FilePath)

    if not FilePath.exists():
       raise Exception("Path or file does not exist!")

    if not FilePath.is_file():
       raise Exception("Path does not lead to a file!")

    if FilePath.suffix.lower() != '.json':
        raise Exception("File is not json!")

    Content = FilePath.read_text()
    Tickers = json.loads(Content)


    Result = {}

    for Index, Ticker in enumerate(Tickers):

        Asset = yf.Ticker(Ticker)
        HistoricalData = Asset.history(period="7d")

        if HistoricalData.empty:
            continue

        CurrentPrice = HistoricalData["Close"].dropna().iloc[-1]

        DateEnd = datetime.now()
        DateStart = DateEnd - timedelta(days=365)

        Dividends = Asset.dividends
        Dividends.index = Dividends.index.tz_localize(None)
        DividendHistory = Dividends.loc[DateStart:DateEnd]

        DividendData = {}

        for Date, Value in DividendHistory.items():

            DividendData[Date.strftime("%Y-%m-%d")] =  float(Value)

        Result[Ticker] = {"CurrentPrice": CurrentPrice, "DividendData": DividendData}

    print(json.dumps(Result))

except Exception as ex:

    print("Something went wrong ...\n"+ str(ex))
    sys.exit(1)
