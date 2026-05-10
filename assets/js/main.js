document.addEventListener("DOMContentLoaded", () => {
  // Basic interaction for smoother UI
  const inputs = document.querySelectorAll(".form-control");
  inputs.forEach((input) => {
    input.addEventListener("focus", () => {
      input.parentElement.classList.add("focused");
    });
    input.addEventListener("blur", () => {
      if (input.value === "") {
        input.parentElement.classList.remove("focused");
      }
    });
  });

  console.log("Adabera.lk Loaded");
});
