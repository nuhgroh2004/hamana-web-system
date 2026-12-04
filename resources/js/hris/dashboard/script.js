function renderAvatar() {
    const avatar = document.getElementById('av3');

    if (!avatar) {
        return;
    }

    const pattern = ['01010', '11111', '01110', '11011', '01010'];
    let markup = '<rect width="5" height="5" fill="#fbeaf5"/>';

    pattern.forEach((row, y) => {
        for (let x = 0; x < 5; x += 1) {
            if (row[x] === '1') {
                const color = (x + y) % 2 ? '#e279bd' : '#d65aab';
                markup += `<rect x="${x}" y="${y}" width="1" height="1" fill="${color}"/>`;
            }
        }
    });

    avatar.innerHTML = markup;
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', renderAvatar);
} else {
    renderAvatar();
}

document.addEventListener('livewire:navigated', renderAvatar);
