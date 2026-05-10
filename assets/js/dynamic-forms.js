// assets/js/dynamic-forms.js

// District → Cities map, loaded from JSON
let locationData = {};

async function loadLocationData() {
    if (Object.keys(locationData).length > 0) return;
    try {
        const response = await fetch('assets/cities-by-district.json');
        const data = await response.json();
        for (const district in data) {
            locationData[district] = data[district].cities;
        }
    } catch(e) {
        console.error("Failed to load location data", e);
    }
}

let carData = {};

async function loadCarData() {
    if (Object.keys(carData).length > 0) return;
    try {
        const response = await fetch('assets/car-models.json');
        const data = await response.json();
        data.forEach(item => {
            if(item.brand && item.models) {
                carData[item.brand] = item.models;
            }
        });
    } catch (e) {
        console.error("Failed to load car models", e);
    }
}

let motoData = {};

async function loadMotoData() {
    if (Object.keys(motoData).length > 0) return;
    try {
        const response = await fetch('assets/motorcycle_brands_and_models.json');
        const data = await response.json();
        data.forEach(item => {
            if(item.brand && item.models) {
                motoData[item.brand] = item.models;
            }
        });
    } catch (e) {
        console.error("Failed to load motorcycle models", e);
    }
}

const fuelTypes = ["Petrol", "Diesel", "Hybrid", "Electric","PHEV"];
const landPricingUnits = ["Per Perch", "Per Acre", "For the Full Land"];
const houseFeatures = ["A/C", "Hot Water", "Garage", "Garden", "Swimming Pool", "Security System","Furnished","Unfurnished","Semi-furnished"];

// Utility to cleanly render Options
function populateSelect(selectElement, optionsArray, defaultText, selectedValue = "") {
    if(!selectElement) return;
    selectElement.innerHTML = `<option value="">${defaultText}</option>`;
    optionsArray.forEach(option => {
        let selectedStr = (option === selectedValue) ? "selected" : "";
        selectElement.innerHTML += `<option value="${option}" ${selectedStr}>${option}</option>`;
    });
}

/**
 * Like populateSelect() but appends an "Other (type manually)" sentinel option.
 * If selectedValue is not found in optionsArray, it pre-selects "Other" and
 * populates the paired custom text input with the saved value.
 * @param {HTMLSelectElement} selectEl
 * @param {string[]} optionsArray
 * @param {string} defaultText
 * @param {HTMLInputElement|null} customInput - the sibling text input shown when "Other" is chosen
 * @param {string} selectedValue - previously saved value (may be a custom string)
 */
function populateSelectWithCustom(selectEl, optionsArray, defaultText, customInput, selectedValue = "") {
    if (!selectEl) return;
    const OTHER = "__other__";
    const savedName = selectEl.name;

    selectEl.innerHTML = `<option value="">${defaultText}</option>`;
    let foundInList = false;
    optionsArray.forEach(option => {
        const isSelected = (option === selectedValue);
        if (isSelected) foundInList = true;
        selectEl.innerHTML += `<option value="${option}" ${isSelected ? "selected" : ""}>${option}</option>`;
    });
    selectEl.innerHTML += `<option value="${OTHER}">Other (type manually)</option>`;

    function applyOther(isOther) {
        if (!customInput) return;
        if (isOther) {
            customInput.style.display = "block";
            customInput.name = savedName;
            selectEl.name = "";
            customInput.focus();
        } else {
            customInput.style.display = "none";
            customInput.name = "";
            selectEl.name = savedName;
            customInput.value = "";
        }
    }

    if (selectedValue && !foundInList) {
        selectEl.value = OTHER;
        if (customInput) customInput.value = selectedValue;
        applyOther(true);
    } else {
        applyOther(false);
    }

    selectEl.addEventListener('change', function() {
        applyOther(this.value === OTHER);
    });
}


/**
 * Reads the effective value from a select that uses populateSelectWithCustom().
 * If "Other" is selected, returns the custom input's value instead.
 */
function getSelectOrCustomValue(selectEl, customInput) {
    if (!selectEl) return "";
    if (selectEl.value === "__other__") return customInput ? customInput.value.trim() : "";
    return selectEl.value;
}
