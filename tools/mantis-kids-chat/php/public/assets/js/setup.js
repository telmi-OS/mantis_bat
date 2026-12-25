"use strict";
(() => {
  const network = document.getElementById("network-fields");
  const standalone = document.getElementById("standalone-fields");
  const choices = document.querySelectorAll('input[name="mode"]');
  if (!network || !standalone || !choices.length) return;
  const update = () => {
    const useNetwork = document.querySelector('input[name="mode"]:checked')?.value === "network";
    network.hidden = !useNetwork;
    standalone.hidden = useNetwork;
    standalone.open = !useNetwork;
    const registry = network.querySelector('[name="registry_url"]');
    registry.required = useNetwork;
  };
  for (const choice of choices) choice.addEventListener("change", update);
  update();
})();
