let box1 = document.getElementById("box1");
let box2 = document.getElementById("box2");
let box3 = document.getElementById("box3");
let news1 = document.getElementById("news1");
let news2 = document.getElementById("news2");
let news3 = document.getElementById("news3");

const apiKey = "2f78b644a2f242cd84553758ee61f741";
const fallbackImage = "https://via.placeholder.com/800x500?text=Actualité";

function truncate(text, max) {
  if (!text) return "";
  return text.length > max ? text.slice(0, max) + "..." : text;
}

function preloadImage(src) {
  return new Promise(resolve => {
    const img = new Image();
    img.onload = () => resolve(src);
    img.onerror = () => resolve(fallbackImage);
    img.src = src || fallbackImage;
  });
}

async function fadeUpdate(element, text, image, box, url) {
  const finalImage = await preloadImage(image);

  element.classList.remove("visible");
  element.classList.add("hidden");

  box.classList.remove("visible");
  box.classList.add("hidden");

  setTimeout(() => {
    element.textContent = text;

    box.style.backgroundImage = `url(${finalImage})`;
    box.style.backgroundSize = "cover";
    box.style.backgroundPosition = "center";
    box.style.cursor = "pointer";
    box.onclick = () => window.open(url, "_blank");

    element.classList.remove("hidden");
    element.classList.add("visible");

    box.classList.remove("hidden");
    box.classList.add("visible");
  }, 500);
}

async function chargerNews() {
  try {
    const res = await fetch(
      `https://api.worldnewsapi.com/search-news?language=fr&number=6&api-key=${apiKey}`
    );
    if (!res.ok) throw new Error(res.status);

    const data = await res.json();
    if (!data.news || data.news.length < 3) return;

    const start = Math.floor(Math.random() * (data.news.length - 3));

    await fadeUpdate(
      news1,
      truncate(data.news[start].summary, 400),
      data.news[start].image,
      box1,
      data.news[start].url
    );

    await fadeUpdate(
      news2,
      truncate(data.news[start + 1].summary, 260),
      data.news[start + 1].image,
      box2,
      data.news[start + 1].url
    );

    await fadeUpdate(
      news3,
      truncate(data.news[start + 2].summary, 260),
      data.news[start + 2].image,
      box3,
      data.news[start + 2].url
    );
  } catch (err) {
    console.error("Erreur WorldNews :", err);
    news1.textContent = "Impossible de charger les actualités.";
  }
}

// lancement
chargerNews();
setInterval(chargerNews, 5 * 60 * 1000);
