document.querySelectorAll('.time-range-button').forEach((Button) => {
    Button.addEventListener('click', () => {
        const CurrentUrl = new URL(window.location.href);
        CurrentUrl.searchParams.set('TimeRange', Button.dataset.timeRange);
        window.location.assign(CurrentUrl);
    });
});
