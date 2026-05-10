document.addEventListener("DOMContentLoaded", () => {
  const form = document.getElementById("profile-form");
  if (!form) return;

  const originals = {};
  form.querySelectorAll("[data-label]").forEach((input) => {
    originals[input.name] = input.value;
  });

  form.addEventListener("submit", (event) => {
    const changedFields = Array.from(form.querySelectorAll("[data-label]")).filter((input) => {
      if (input.type === "password") return input.value.trim() !== "";
      return input.value !== originals[input.name];
    }).map((input) => input.dataset.label || input.name);

    const foto = document.getElementById("foto_perfil");
    if (foto && foto.files.length > 0) {
      changedFields.push("foto de perfil");
    }

    if (changedFields.length === 0) return;

    const message = [
      "Estas seguro que quieres guardar estos cambios?",
      "",
      ...changedFields.map((label) => `- ${label}`)
    ].join("\n");

    if (!confirm(message)) {
      event.preventDefault();
    }
  });
});
