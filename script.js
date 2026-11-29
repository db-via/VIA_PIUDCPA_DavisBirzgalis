/*
CELESTIAL BODY DATA
Loaded dynamically from the MySQL database through the PHP API.
*/

let kerbol = null;
let planets = [];
let celestialBodies = [];
let overviewScale = 1;

// Convert a raw database row into the object shape used by the existing UI code.
function mapDatabaseBody(row) {
    return {
        id: Number(row.id),
        name: row.name,
        type: row.type,
        parent_id: row.parent_id !== null ? Number(row.parent_id) : null,
        x: row.x ?? (row.x_position !== null ? Number(row.x_position) : null),
        size: row.size ?? Number(row.display_size),
        image: row.image ?? row.image_path ?? "",
        wiki: row.wiki ?? row.wiki_url ?? "",
        description: row.description ?? "",
        audio: row.audio ?? row.audio_path ?? "",
        stats: row.stats ?? {},
        moons: Array.isArray(row.moons) ? row.moons : []
    };
}

// Accept either the current flat API response or the later nested response.
function normalizeApiData(data) {

    // Nested format:
    // { kerbol: {...}, planets: [...] }
    if (data && data.kerbol && Array.isArray(data.planets)) {

        const loadedKerbol =
            mapDatabaseBody(data.kerbol);

        const loadedPlanets =
            data.planets.map(planet => {

                const mappedPlanet =
                    mapDatabaseBody(planet);

                mappedPlanet.moons =
                    (planet.moons || [])
                        .map(mapDatabaseBody);

                return mappedPlanet;
            });

        return {
            kerbol: loadedKerbol,
            planets: loadedPlanets
        };
    }

    // Flat format:
    // [{...}, {...}, ...]
    if (Array.isArray(data)) {

        const bodies =
            data.map(mapDatabaseBody);

        const byId =
            new Map(
                bodies.map(body => [
                    body.id,
                    body
                ])
            );

        // Attach moons to their parent planets.
        bodies.forEach(body => {

            if (
                body.type === "Moon" &&
                body.parent_id !== null
            ) {

                const parent =
                    byId.get(body.parent_id);

                if (parent) {
                    parent.moons.push(body);
                }
            }
        });

        return {

            kerbol:
                bodies.find(
                    body =>
                        body.type === "Star"
                ) || null,

            planets:
                bodies.filter(body =>
                    body.type === "Planet" ||
                    body.type === "Dwarf Planet"
                )
        };
    }

    throw new Error(
        "Unexpected API response format."
    );
}


/*
DOM REFERENCES AND APPLICATION STATE
*/

const kerbolButton =
    document.getElementById("kerbol");

const planetContainer =
    document.getElementById("planet-container");

const starField =
    document.getElementById("star-field");

const systemView =
    document.getElementById("system-view");

const clickHint =
    document.getElementById("click-hint");

const infoPanel =
    document.getElementById("info-panel");

const infoClose =
    document.getElementById("info-close");

const infoImage =
    document.getElementById("info-image");

const infoName =
    document.getElementById("info-name");

const infoPrev =
    document.getElementById("info-prev");

const infoNext =
    document.getElementById("info-next");

const infoType =
    document.getElementById("info-type");

const infoDescription =
    document.getElementById("info-description");

const infoStatistics =
    document.getElementById("info-statistics");

const ambientPlayer =
    document.getElementById("ambient-player");

const ambientName =
    document.getElementById("ambient-name");

const creditsButton =
    document.getElementById("credits-button");

const creditsPanel =
    document.getElementById("credits-panel");

const creditsClose =
    document.getElementById("credits-close");


// Shared state
let currentBodyIndex = 0;

let camera = {
    scale: 1,
    x: 0,
    y: 0
};


/*
STARTUP BEHAVIOR
*/

// Hide welcome hint after a short delay.
setTimeout(() => {

    if (clickHint) {
        clickHint.classList.add("hide");
    }

}, 1500);


// Open credits.
if (creditsButton) {

    creditsButton.addEventListener(
        "click",
        () => {

            creditsPanel.classList.add(
                "open"
            );
        }
    );
}


// Close credits.
if (creditsClose) {

    creditsClose.addEventListener(
        "click",
        () => {

            creditsPanel.classList.remove(
                "open"
            );
        }
    );
}


/*
BACKGROUND STARS
*/

if (starField) {

    for (let i = 0; i < 300; i++) {

        const star =
            document.createElement("div");

        star.className =
            "background-star";

        const size =
            Math.random() * 2 + 0.5;

        star.style.width =
            size + "px";

        star.style.height =
            size + "px";

        star.style.left =
            Math.random() * 100 + "%";

        star.style.top =
            Math.random() * 100 + "%";

        star.style.setProperty(
            "--minimum-opacity",
            "0.15"
        );

        star.style.setProperty(
            "--maximum-opacity",
            "0.8"
        );

        star.style.setProperty(
            "--twinkle-speed",
            Math.random() * 5 + 3 + "s"
        );

        starField.appendChild(star);
    }
}


/*
KERBOL SETUP
*/

// Update the existing Kerbol button
// using the data loaded from MySQL.
function setupKerbol() {

    if (
        !kerbol ||
        !kerbolButton
    ) {
        return;
    }

    const image =
        kerbolButton.querySelector("img");

    if (image) {

        setBodyImage(image, kerbol.image);

        image.alt =
            kerbol.name;
    }

    kerbolButton.onclick = () => {

        selectBody(
            kerbolButton
        );

        showInfo(
            kerbol
        );
    };
}

function getScaledPlanetPosition(planet) {
    const positions = planets.map(body => Number(body.x));
    const maxPosition = Math.max(0, ...positions);
    // Reserve room for Kerbol and the outermost planet.
    return maxPosition > 0 ? 4 + Number(planet.x) / maxPosition * 82 : 50;
}

// Keep the overview proportional while making space for added bodies.
function getSystemScale() {
    const width = planetContainer.clientWidth || window.innerWidth;
    const height = planetContainer.clientHeight || window.innerHeight;
    let scale = Math.min(1, Math.sqrt(7 / Math.max(1, planets.length)));

    for (let i = 1; i < planets.length; i++) {
        const previous = planets[i - 1];
        const current = planets[i];
        const distance = (getScaledPlanetPosition(current) -
            getScaledPlanetPosition(previous)) * width / 100;
        const radii = (Number(previous.size) + Number(current.size)) / 2;
        if (distance > 0 && radii > 0) {
            scale = Math.min(scale, distance / (radii + 16));
        }
    }

    // Reserve vertical space for the deepest moon chain.
    for (const planet of planets) {
        let bottom = Number(planet.size) / 2;
        let center = 0;
        let previousRadius = bottom;
        (planet.moons || []).forEach((moon, index) => {
            const radius = Number(moon.size) / 2;
            center += index === 0
                ? previousRadius + Math.max(40, radius + 12)
                : Math.max(48, previousRadius + radius + 12);
            bottom = center + radius;
            previousRadius = radius;
        });
        if (bottom > 0) {
            scale = Math.min(scale, Math.max(1, height / 2 - 36) / bottom);
        }
    }
    return Math.max(0.15, scale);
}

/*
PLANET SYSTEM CREATION
*/

function createSystem() {

    if (!planetContainer) {
        return;
    }

    // Remove any old dynamically generated planets.
    planetContainer.innerHTML = "";

    overviewScale = getSystemScale();
    systemView?.style.setProperty("--overview-scale", overviewScale);
    setupKerbol();


    planets.forEach(planet => {

        const system =
            document.createElement("div");

        system.className =
            "planet-system";

        const displayX =
            getScaledPlanetPosition(planet);

        system.style.left =
            displayX + "%";


        system.style.setProperty(
            "--planet-width",
            planet.size * overviewScale + "px"
        );

        system.style.setProperty(
            "--planet-height",
            planet.size * overviewScale + "px"
        );


        const button =
            document.createElement("button");

        button.className =
            "planet";

        button.type =
            "button";


        const image =
            document.createElement("img");

        setBodyImage(image, planet.image);

        image.alt =
            planet.name;

        button.appendChild(image);


        const label =
            document.createElement("div");

        label.className =
            "planet-label";

        label.textContent =
            planet.name;


        button.addEventListener(
            "click",
            () => {

                selectBody(button);
                showInfo(planet);
            }
        );


        system.appendChild(button);
        system.appendChild(label);


        if (
            planet.moons &&
            planet.moons.length > 0
        ) {

            createMoons(
                system,
                planet
            );
        }


        planetContainer.appendChild(
            system
        );
    });
}


/*
DATABASE LOADING
*/

async function loadBodies() {

    try {

        const response =
            await fetch(
                "API/get_bodies.php"
            );


        if (!response.ok) {

            throw new Error(
                `HTTP ${response.status}: Could not load celestial bodies.`
            );
        }


        const data =
            await response.json();


        const normalized =
            normalizeApiData(data);


        kerbol =
            normalized.kerbol;

        planets =
            normalized.planets;

        planets.sort((a, b) => a.x - b.x);

        // Recreate the same navigation order
        // that the old hardcoded version used.
        celestialBodies = [

            ...(kerbol
                ? [kerbol]
                : []),

            ...planets.flatMap(
                planet => [

                    planet,

                    ...(planet.moons || [])
                ]
            )
        ];


        currentBodyIndex = 0;


        createSystem();


        console.log(
            `Loaded ${celestialBodies.length} celestial bodies from the database.`
        );

    } catch (error) {

        console.error(
            "Database loading failed:",
            error
        );
    }
}


/*
MOON CREATION
*/

function createMoons(
    system,
    planet
) {

    const planetRadius = Number(planet.size) / 2;
    let previousRadius = planetRadius;
    let previousCenter = 0;
    const moonPositions = planet.moons.map((moon, index) => {
        const radius = Number(moon.size) / 2;
        const distance = index === 0
            ? planetRadius + Math.max(40, radius + 12)
            : Math.max(48, previousRadius + radius + 12);
        previousCenter += distance;
        previousRadius = radius;
        return previousCenter;
    });

    const line = document.createElement("div");
    line.className = "moon-line";
    line.style.height = (moonPositions.at(-1) - planetRadius) * overviewScale + "px";
    system.appendChild(line);

    planet.moons.forEach((moon, index) => {
            const y = moonPositions[index] * overviewScale;

            const button =
                document.createElement(
                    "button"
                );

            button.className =
                "moon";

            button.type =
                "button";


            button.style.top =
                y + "px";


            button.style.setProperty(
                "--moon-width",
                moon.size * overviewScale + "px"
            );

            button.style.setProperty(
                "--moon-height",
                moon.size * overviewScale + "px"
            );


            const image =
                document.createElement(
                    "img"
                );

            setBodyImage(image, moon.image);

            image.alt =
                moon.name;


            button.appendChild(
                image
            );


            const label =
                document.createElement(
                    "div"
                );

            label.className =
                "moon-label";

            label.textContent =
                moon.name;

            label.style.top =
                y + "px";


            label.style.setProperty(
                "--moon-label-offset",
                moon.size * overviewScale / 2 +
                    12 +
                    "px"
            );


            button.addEventListener(
                "click",
                () => {

                    selectBody(button);
                    showInfo(moon);
                }
            );


            system.appendChild(
                button
            );

            system.appendChild(
                label
            );
        }
    );
}

/*
INFORMATION PANEL
*/

function showInfo(body) {

    if (!infoPanel) {
        return;
    }


    currentBodyIndex =
        celestialBodies.indexOf(
            body
        );


    setBodyImage(infoImage, body.image);

    infoImage.alt =
        "Image of " +
        (body.name || "Unknown");


    infoImage.onclick = () => {

        if (body.wiki) {

            window.open(
                body.wiki,
                "_blank"
            );
        }
    };


    infoImage.style.cursor =
        body.wiki
            ? "pointer"
            : "default";


    infoName.textContent =
        `${body.name || "Unknown"} (${currentBodyIndex + 1}/${celestialBodies.length})`;


    infoType.textContent =
        body.type ||
        "Celestial Body";


    infoDescription.textContent =
        body.description ||
        "No description available.";


    /*
    STATISTICS
    */

    infoStatistics.innerHTML =
        "";


    if (body.stats) {

        for (
            const [name, value]
            of Object.entries(
                body.stats
            )
        ) {

            const row =
                document.createElement(
                    "div"
                );

            row.className =
                "stat-row";


            const statName =
                document.createElement(
                    "span"
                );

            statName.className =
                "stat-name";

            statName.textContent =
                name;


            const statValue =
                document.createElement(
                    "span"
                );

            statValue.className =
                "stat-value";

            statValue.textContent =
                value;


            row.append(
                statName,
                statValue
            );


            infoStatistics.appendChild(
                row
            );
        }
    }


    /*
    AUDIO
    */

    ambientPlayer.pause();


    if (body.audio) {

        ambientName.textContent =
            body.name +
            " Ambient";


        const nextSource =
            new URL(
                body.audio,
                window.location.href
            ).href;


        if (
            ambientPlayer.src
            !== nextSource
        ) {

            ambientPlayer.src =
                body.audio;

            ambientPlayer.load();
        }


        ambientPlayer
            .play()
            .catch(error => {

                console.warn(
                    "Could not play ambient audio:",
                    error
                );
            });

    } else {

        ambientName.textContent =
            "No ambient track";


        ambientPlayer.removeAttribute(
            "src"
        );

        ambientPlayer.load();
    }


    infoPanel.classList.add(
        "open"
    );


    infoPanel.setAttribute(
        "aria-hidden",
        "false"
    );
}


/*
SELECTION AND CAMERA CONTROL
*/

function selectBody(body) {

    if (!body) {
        return;
    }


    document
        .querySelectorAll(
            ".selected"
        )
        .forEach(element => {

            element.classList.remove(
                "selected"
            );
        });


    body.classList.add(
        "selected"
    );


    focusSystemOn(body);
}


function focusSystemOn(body) {

    if (!systemView) {
        return;
    }


    const rect = body.getBoundingClientRect();
    const viewRect = systemView.getBoundingClientRect();
    const transform = getComputedStyle(systemView).transform;
    const actualScale = transform === "none" ? 1 : new DOMMatrixReadOnly(transform).a;
    const bodyX = (rect.left + rect.width / 2 - viewRect.left) / actualScale;
    const bodyY = (rect.top + rect.height / 2 - viewRect.top) / actualScale;
    const bodySize = Math.max(body.offsetWidth, body.offsetHeight) / 2;

    const scale =
        body.id === "kerbol"

            ? 1.5 / overviewScale

            : Math.min(
                6,
                Math.max(
                    1.8,
                    200 / bodySize
                )
            );


    const targetX =
        window.innerWidth / 2;


    const targetY =
        window.innerHeight / 2;


    camera = {

        scale,

        x:
            targetX -
            bodyX * scale,

        y:
            targetY -
            bodyY * scale
    };


    systemView.style.transform =
        `translate(${camera.x}px, ${camera.y}px) scale(${camera.scale})`;
}


function resetSystemView() {

    camera = {
        scale: 1,
        x: 0,
        y: 0
    };


    if (systemView) {

        systemView.style.transform =
            "";
    }
}


/*
CLOSE INFORMATION PANEL
*/

function closeInfo() {

    if (!infoPanel) {
        return;
    }


    infoPanel.classList.remove(
        "open"
    );


    infoPanel.setAttribute(
        "aria-hidden",
        "true"
    );


    ambientPlayer.pause();


    resetSystemView();


    document
        .querySelectorAll(
            ".selected"
        )
        .forEach(element => {

            element.classList.remove(
                "selected"
            );
        });
}

// CELESTIAL BODY IMAGE FALLBACK
const fallbackImage = "Images/FallbackImage.png";

function setBodyImage(imageElement, imagePath) {

    imageElement.onerror = function () {

        this.onerror = null;

        this.src = fallbackImage;
    };

    imageElement.src =
        imagePath?.trim() || fallbackImage;
}


/*
PANEL CONTROLS
*/

if (infoClose) {

    infoClose.addEventListener(
        "click",
        closeInfo
    );
}


/*
KEYBOARD CONTROLS
*/

document.addEventListener(
    "keydown",
    event => {

        if (
            event.key === "Escape" &&
            infoPanel.classList.contains(
                "open"
            )
        ) {

            closeInfo();
        }


        if (
            event.key === "ArrowLeft" &&
            infoPanel.classList.contains(
                "open"
            )
        ) {

            showPreviousBody();
        }


        if (
            event.key === "ArrowRight" &&
            infoPanel.classList.contains(
                "open"
            )
        ) {

            showNextBody();
        }


        if (
            event.key === "ArrowDown" &&
            infoPanel.classList.contains(
                "open"
            )
        ) {

            event.preventDefault();


            infoPanel.scrollBy({

                top: 80,

                behavior:
                    "smooth"
            });
        }


        if (
            event.key === "ArrowUp" &&
            infoPanel.classList.contains(
                "open"
            )
        ) {

            event.preventDefault();


            infoPanel.scrollBy({

                top: -80,

                behavior:
                    "smooth"
            });
        }
    }
);


/*
PREVIOUS / NEXT NAVIGATION
*/

function getBodyButton(body) {

    return [
        ...document.querySelectorAll(
            "#kerbol, .planet, .moon"
        )
    ].find(button => {

        const image =
            button.querySelector(
                "img"
            );


        return (
            image &&
            image.alt === body.name
        );
    });
}


function showPreviousBody() {

    if (
        celestialBodies.length === 0
    ) {
        return;
    }


    currentBodyIndex--;


    if (
        currentBodyIndex < 0
    ) {

        currentBodyIndex =
            celestialBodies.length - 1;
    }


    const body =
        celestialBodies[
            currentBodyIndex
        ];


    selectBody(
        getBodyButton(body)
    );


    showInfo(body);
}


function showNextBody() {

    if (
        celestialBodies.length === 0
    ) {
        return;
    }


    currentBodyIndex++;


    if (
        currentBodyIndex >=
        celestialBodies.length
    ) {

        currentBodyIndex = 0;
    }


    const body =
        celestialBodies[
            currentBodyIndex
        ];


    selectBody(
        getBodyButton(body)
    );


    showInfo(body);
}


if (infoPrev) {

    infoPrev.addEventListener(
        "click",
        showPreviousBody
    );
}


if (infoNext) {

    infoNext.addEventListener(
        "click",
        showNextBody
    );
}


/*
NUMBER-KEY NAVIGATION
1 = Star
2+ = Main planets / dwarf planets
*/

document.addEventListener(
    "keydown",
    event => {

        if (
            event.key >= "1" &&
            event.key <= "8"
        ) {

            // Calculated dynamically,
            // because celestialBodies
            // is loaded asynchronously.
            const mainCelestialBodies =
                celestialBodies.filter(
                    body =>
                        body.type === "Star" ||
                        body.type === "Planet" ||
                        body.type ===
                            "Dwarf Planet"
                );


            const index =
                parseInt(event.key) - 1;


            if (
                index <
                mainCelestialBodies.length
            ) {

                const body =
                    mainCelestialBodies[
                        index
                    ];


                selectBody(
                    getBodyButton(body)
                );


                showInfo(body);
            }
        }
    }
);


/*
FORM PAGE HANDOFF
*/

const submitPlanetLink =
    document.getElementById(
        "submit-planet-link"
    );


if (submitPlanetLink) {

    submitPlanetLink.addEventListener(
        "click",
        () => {

            sessionStorage.setItem(
                "play-form-music",
                "true"
            );
        }
    );
}


/*
START APPLICATION
*/

let resizeTimer;
window.addEventListener("resize", () => {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(() => {
        if (!celestialBodies.length) return;
        const selected = infoPanel?.classList.contains("open")
            ? celestialBodies[currentBodyIndex] : null;
        createSystem();
        if (selected) selectBody(getBodyButton(selected));
        else resetSystemView();
    }, 100);
});

loadBodies();