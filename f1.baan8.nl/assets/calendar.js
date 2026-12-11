(() => {
  'use strict';
  const search = document.getElementById('raceSearch');
  const sprint = document.getElementById('sprintFilter');
  const grid = document.getElementById('raceGrid');
  const empty = document.getElementById('raceSearchEmpty');
  if (!search || !sprint || !grid || !empty) return;

  const normalize = value => String(value || '').toLocaleLowerCase('nl-NL')
    .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
    .replace(/[^\p{L}\p{N}]+/gu, ' ').trim();
  const cards = [...grid.querySelectorAll('.race-card')].map(card => ({
    element: card,
    // The searchable text is supplied by the server: country, Grand Prix name, circuit.
    words: normalize(card.dataset.search),
    sprint: card.dataset.sprint === '1'
  }));
  const update = () => {
    const terms = normalize(search.value).split(/\s+/).filter(Boolean);
    let shown = 0;
    for (const card of cards) {
      const match = terms.every(term => card.words.includes(term)) &&
        (sprint.value !== 'sprint' || card.sprint);
      card.element.hidden = !match;
      if (match) shown++;
    }
    empty.hidden = shown !== 0;
  };
  search.addEventListener('input', update);
  search.addEventListener('search', update);
  sprint.addEventListener('change', update);
  update();
})();