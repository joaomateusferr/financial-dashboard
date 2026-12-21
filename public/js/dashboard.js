const Dashboard = {
    filterOptions(SearchText) {
        const SearchTerm = SearchText.trim().toLocaleLowerCase();
        const Options = document.querySelectorAll('.options-list .options-item');

        Options.forEach((Option) => {
            const OptionText = Option.textContent.trim().toLocaleLowerCase();
            Option.style.display = OptionText.includes(SearchTerm) ? '' : 'none';
        });
    }
};

const SearchInput = document.querySelector('#dashboard-search');

SearchInput?.addEventListener('input', (Event) => {
    Dashboard.filterOptions(Event.currentTarget.value);
});
