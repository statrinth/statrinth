let searchTimeout = null;

document.getElementById('searchInput').addEventListener('input', function () {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(search, 500);
});

function search() {
    fetch('https://api.modrinth.com/v2/search?query=' + encodeURIComponent(document.getElementById('searchInput').value))
        .then(response => response.json())
        .then(data => {
            const hitsDiv = document.getElementById('hits');
            hitsDiv.innerHTML = '';
            data.hits.forEach(hit => {
                const hitDiv = document.createElement('div');
                hitDiv.textContent = hit.title;
                hitsDiv.appendChild(hitDiv);
            });
        })
        .catch(error => {
            console.error('Error:', error);
        });
}