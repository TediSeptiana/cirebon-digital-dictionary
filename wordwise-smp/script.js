'use strict';
const $ = (selector) => document.querySelector(selector);
const FAVORITES_KEY = 'wordwise-smp-favorites';
const offlineWords = {
  happy: { part: 'adjective', definition: 'Feeling or showing pleasure or joy.', translation: 'Senang / bahagia', example: 'I feel happy when I meet my friends.', synonyms: ['glad', 'joyful'], antonyms: ['sad'] },
  brave: { part: 'adjective', definition: 'Ready to face danger or difficulty.', translation: 'Berani', example: 'The brave girl helped her friend.', synonyms: ['courageous', 'bold'], antonyms: ['afraid'] },
  dream: { part: 'noun', definition: 'A strong hope or ambition.', translation: 'Mimpi / cita-cita', example: 'My dream is to become a scientist.', synonyms: ['ambition', 'hope'], antonyms: [] },
  friend: { part: 'noun', definition: 'A person you like and know well.', translation: 'Teman / sahabat', example: 'My best friend helps me study.', synonyms: ['buddy', 'companion'], antonyms: ['enemy'] },
  curious: { part: 'adjective', definition: 'Eager to know or learn something.', translation: 'Penasaran / ingin tahu', example: 'I am curious about the stars.', synonyms: ['interested', 'inquisitive'], antonyms: ['uninterested'] },
  school: { part: 'noun', definition: 'A place where students learn.', translation: 'Sekolah', example: 'We go to school every morning.', synonyms: ['academy'], antonyms: [] },
  amazing: { part: 'adjective', definition: 'Very surprising or impressive.', translation: 'Luar biasa', example: 'The science experiment was amazing.', synonyms: ['wonderful', 'incredible'], antonyms: ['ordinary'] },
  kind: { part: 'adjective', definition: 'Friendly, generous, and caring.', translation: 'Baik hati', example: 'She is kind to everyone.', synonyms: ['caring', 'nice'], antonyms: ['cruel'] },
  learn: { part: 'verb', definition: 'To gain knowledge or skill.', translation: 'Belajar', example: 'I learn five new words every day.', synonyms: ['study'], antonyms: [] },
  adventure: { part: 'noun', definition: 'An unusual and exciting experience.', translation: 'Petualangan', example: 'Our trip to the forest was an adventure.', synonyms: ['journey'], antonyms: [] }
};
const quizBank = [
  { word: 'brave', answer: 'Berani', choices: ['Takut', 'Berani', 'Lelah', 'Bingung'] },
  { word: 'curious', answer: 'Penasaran', choices: ['Marah', 'Penasaran', 'Kenyang', 'Sepi'] },
  { word: 'friend', answer: 'Teman', choices: ['Guru', 'Saudara', 'Teman', 'Tetangga'] },
  { word: 'amazing', answer: 'Luar biasa', choices: ['Biasa saja', 'Sulit', 'Luar biasa', 'Lambat'] },
  { word: 'learn', answer: 'Belajar', choices: ['Belajar', 'Berlari', 'Memasak', 'Tidur'] },
  { word: 'kind', answer: 'Baik hati', choices: ['Pemarah', 'Tinggi', 'Baik hati', 'Kaya'] },
  { word: 'dream', answer: 'Mimpi', choices: ['Rumah', 'Mimpi', 'Buku', 'Kucing'] },
  { word: 'school', answer: 'Sekolah', choices: ['Sekolah', 'Pasar', 'Taman', 'Kantor'] }
];
let lastSearch = null;
let quiz = [], quizIndex = 0, score = 0, answered = false;
function escapeHTML(value) { return String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char])); }
function loadFavorites() { try { const value = JSON.parse(localStorage.getItem(FAVORITES_KEY) || '[]'); return Array.isArray(value) ? value.filter(item => typeof item?.word === 'string').slice(0, 100) : []; } catch { return []; } }
function saveFavorites(items) { try { localStorage.setItem(FAVORITES_KEY, JSON.stringify(items)); } catch { alert('Penyimpanan browser tidak tersedia.'); } }
function speak(word, audioUrl) {
  if (audioUrl) { const audio = new Audio(audioUrl); audio.play().catch(() => speak(word)); return; }
  if (!('speechSynthesis' in window)) { alert('Browser ini belum mendukung fitur pengucapan.'); return; }
  window.speechSynthesis.cancel();
  const utterance = new SpeechSynthesisUtterance(word); utterance.lang = 'en-US'; utterance.rate = 0.85; window.speechSynthesis.speak(utterance);
}
function renderFavorites() {
  const items = loadFavorites(), target = $('#favorite-list');
  target.innerHTML = items.length ? items.map(item => `<article class="favorite-item"><h3>${escapeHTML(item.word)}</h3><p>${escapeHTML(item.definition || 'Saved vocabulary')}</p><button type="button" data-remove="${escapeHTML(item.word)}">♥ Remove</button></article>`).join('') : '<div class="no-favorites">💗 Belum ada kata favorit. Cari sebuah kata, lalu tekan tombol ♡ Save!</div>';
}
function setSavedButton() {
  const btn = $('#save-word'); if (!btn || !lastSearch) return;
  const saved = loadFavorites().some(item => item.word === lastSearch.word);
  btn.textContent = saved ? '♥ Saved' : '♡ Save'; btn.classList.toggle('saved', saved);
}
function toggleSave() {
  if (!lastSearch) return;
  const items = loadFavorites(); const index = items.findIndex(item => item.word === lastSearch.word);
  if (index >= 0) items.splice(index, 1); else items.unshift({word:lastSearch.word,definition:lastSearch.meanings[0]?.definition || ''});
  saveFavorites(items); renderFavorites(); setSavedButton();
}
async function searchWord(raw) {
  const word = raw.trim().toLowerCase();
  if (!/^[a-z][a-z '-]{0,59}$/.test(word)) { $('#result-area').innerHTML = '<div class="empty-search error-msg">Masukkan kata bahasa Inggris menggunakan huruf A sampai Z.</div>'; return; }
  $('#search-input').value = word;
  $('#result-area').innerHTML = '<div class="empty-search">🔎 Sedang mencari kata...</div>';
  let result = null;
  try {
    const response = await fetch(`https://api.dictionaryapi.dev/api/v2/entries/en/${encodeURIComponent(word)}`);
    if (!response.ok) throw new Error('Word not found');
    const data = await response.json(); const entry = data[0];
    const meanings = entry.meanings.flatMap(group => group.definitions.slice(0, 2).map(def => ({part:group.partOfSpeech,definition:def.definition,example:def.example || '',synonyms:[...new Set([...(def.synonyms || []),...(group.synonyms || [])])].slice(0, 4),antonyms:[...new Set([...(def.antonyms || []),...(group.antonyms || [])])].slice(0, 4)}))).slice(0, 5);
    result = {word:entry.word || word,phonetic:entry.phonetic || entry.phonetics?.find(p=>p.text)?.text || '',audio:entry.phonetics?.find(p=>p.audio)?.audio || '',meanings};
  } catch {
    const local = offlineWords[word];
    if (local) result = {word, phonetic:'', audio:'', meanings:[local], offline:true};
  }
  if (!result) { lastSearch = null; $('#result-area').innerHTML = '<div class="empty-search"><div class="empty-icon">🤔</div><strong>Oops, kata belum ditemukan!</strong><p>Periksa ejaan atau coba kata lain. Koneksi internet diperlukan untuk kata di luar contoh bawaan.</p></div>'; return; }
  lastSearch = result;
  $('#result-area').innerHTML = `<article class="result-card"><div class="result-header"><div><h3 class="result-word">${escapeHTML(result.word)}</h3><p class="pronunciation">${escapeHTML(result.phonetic || (result.offline ? 'English vocabulary' : ''))}</p></div><div class="result-actions"><button type="button" class="round-action" id="speak-word">🔊 Listen</button><button type="button" class="round-action" id="save-word">♡ Save</button></div></div><ul class="meanings-list">${result.meanings.map(meaning => `<li><span class="part-speech">${escapeHTML(meaning.part)}</span><p class="meaning-text">${escapeHTML(meaning.definition)}</p>${meaning.translation ? `<p class="example-text">Arti: ${escapeHTML(meaning.translation)}</p>` : ''}${meaning.example ? `<p class="example-text">“${escapeHTML(meaning.example)}”</p>` : ''}${meaning.synonyms?.length ? `<div class="related-words"><b>Synonyms:</b> ${escapeHTML(meaning.synonyms.join(', '))}</div>` : ''}${meaning.antonyms?.length ? `<div class="related-words"><b>Antonyms:</b> ${escapeHTML(meaning.antonyms.join(', '))}</div>` : ''}</li>`).join('')}</ul>${!result.offline ? '<p class="related-words">Definitions are provided in English by Free Dictionary API.</p>' : '<p class="related-words">📚 Contoh kosakata bawaan WordWise.</p>'}</article>`;
  $('#speak-word').addEventListener('click', () => speak(result.word, result.audio));
  $('#save-word').addEventListener('click', toggleSave); setSavedButton();
}
function seededDayWord() {
  const words = ['curious','brave','amazing','kind','adventure','happy','dream'];
  const day = Math.floor(Date.now() / 86400000);
  const word = words[day % words.length], item = offlineWords[word];
  $('#daily-word').textContent = word; $('#daily-meaning').textContent = item.translation;
  $('#daily-example').textContent = `“${item.example}”`;
  $('#daily-speak').addEventListener('click', () => speak(word));
}
function shuffle(array) { const copy = [...array]; for (let i = copy.length-1; i>0; i--) { const j = Math.floor(Math.random()*(i+1)); [copy[i],copy[j]]=[copy[j],copy[i]]; } return copy; }
function startQuiz() { quiz = shuffle(quizBank).slice(0,5).map(q=>({...q,choices:shuffle(q.choices)})); quizIndex = 0; score = 0; renderQuiz(); }
function renderQuiz() {
  const target = $('#quiz-content');
  if (quizIndex >= quiz.length) { $('#quiz-progress').textContent = 'Completed!'; target.innerHTML = `<div class="quiz-score"><div class="trophy">🏆</div><h3>You got ${score} / ${quiz.length}!</h3><p>${score === quiz.length ? 'Perfect! Kamu hebat!' : 'Good job! Coba lagi dan tingkatkan skormu.'}</p><button type="button" class="quiz-next" id="restart-quiz">Play Again ↻</button></div>`; $('#restart-quiz').addEventListener('click',startQuiz); return; }
  answered = false; const current = quiz[quizIndex]; $('#quiz-progress').textContent = `Question ${quizIndex + 1} / ${quiz.length}`;
  target.innerHTML = `<h3 class="quiz-question">What does “${escapeHTML(current.word)}” mean?</h3><div class="quiz-options">${current.choices.map((choice,i)=>`<button class="quiz-option" type="button" data-choice="${i}">${String.fromCharCode(65+i)}. ${escapeHTML(choice)}</button>`).join('')}</div><div class="quiz-feedback" id="quiz-feedback" role="status"></div><button type="button" class="quiz-next" id="next-question" disabled>${quizIndex===quiz.length-1 ? 'See My Score →' : 'Next Question →'}</button>`;
  target.querySelectorAll('[data-choice]').forEach(button => button.addEventListener('click', () => {
    if (answered) return; answered = true;
    const selected = current.choices[Number(button.dataset.choice)]; const correct = selected===current.answer;
    if (correct) score++;
    target.querySelectorAll('[data-choice]').forEach(option => {option.disabled=true;const value=current.choices[Number(option.dataset.choice)];if(value===current.answer)option.classList.add('correct');else if(option===button)option.classList.add('incorrect');});
    $('#quiz-feedback').textContent = correct ? '🎉 Awesome! Jawabanmu benar!' : `💡 Jawaban yang benar: ${current.answer}`;
    $('#next-question').disabled=false;
  }));
  $('#next-question').addEventListener('click',()=>{quizIndex++;renderQuiz();});
}
$('#search-form').addEventListener('submit',e=>{e.preventDefault();searchWord($('#search-input').value);});
document.querySelectorAll('[data-word]').forEach(button=>button.addEventListener('click',()=>searchWord(button.dataset.word)));
$('#favorite-list').addEventListener('click',e=>{const button=e.target.closest('[data-remove]'); if(!button) return;saveFavorites(loadFavorites().filter(item=>item.word!==button.dataset.remove));renderFavorites();setSavedButton();});
const sections = document.querySelectorAll('main section[id]');
if ('IntersectionObserver' in window) { const observer = new IntersectionObserver(entries=>{entries.forEach(entry=>{if(entry.isIntersecting){document.querySelectorAll('.nav-link').forEach(link=>link.classList.toggle('active',link.dataset.section===entry.target.id));}});},{rootMargin:'-20% 0px -70% 0px'});sections.forEach(s=>observer.observe(s)); }
renderFavorites();seededDayWord();startQuiz();
