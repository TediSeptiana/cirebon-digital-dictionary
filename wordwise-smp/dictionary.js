async function searchWord() {
  const word = document.getElementById("wordInput").value;

  const result = document.getElementById("result");

  if (!word) {
    alert("Please type a word!");
    return;
  }

  result.innerHTML = `
<div class="loading">
🔄 Searching...
</div>
`;

  try {
    const response = await fetch(
      `https://api.dictionaryapi.dev/api/v2/entries/en/${word}`,
    );

    const data = await response.json();

    const meaning = data[0].meanings[0];

    const definition = meaning.definitions[0].definition;

    const example = meaning.definitions[0].example || "No example available";

    const audio = data[0].phonetics.find((p) => p.audio);

    result.innerHTML = `


<div class="word-card">


<h1>
${data[0].word}
</h1>


<button class="sound"
onclick="playSound('${audio ? audio.audio : ""}')">
🔊 Listen
</button>



<h3>
📖 Definition
</h3>

<p>
${definition}
</p>



<h3>
✏️ Example
</h3>

<p>
"${example}"
</p>



<button 
class="save-btn"
onclick="saveWord('${data[0].word}')">

⭐ Save Word

</button>


</div>


`;
  } catch (error) {
    result.innerHTML = `

<div class="not-found">

😢

<h2>
Word Not Found
</h2>

<p>
Try another word.

</p>

</div>

`;
  }
}

function playSound(url) {
  if (url) {
    let audio = new Audio(url);

    audio.play();
  }
}

function saveWord(word) {
  let words = JSON.parse(localStorage.getItem("words")) || [];

  if (!words.includes(word)) {
    words.push(word);

    localStorage.setItem("words", JSON.stringify(words));

    alert(word + " saved!");
  }
}
