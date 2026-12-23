const asText = (value) =>
    String(
        typeof value === "object" && value !== null ? value.name ?? "" : value ?? "",
    ).trim();

const escapeRegExp = (value) => value.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");

export const vehicleNameParts = (vehicle) => {
    const category = asText(vehicle.category);
    const brand = asText(vehicle.brand);
    const model = asText(vehicle.model);
    const normalizedBrand = brand.toLocaleLowerCase();
    const normalizedModel = model.toLocaleLowerCase();
    const modelAlreadyIncludesBrand =
        normalizedBrand !== "" &&
        (normalizedModel === normalizedBrand ||
            normalizedModel.startsWith(`${normalizedBrand} `));

    return [category, modelAlreadyIncludesBrand ? "" : brand, model].filter(Boolean);
};

const cleanedTitle = (vehicle) => {
    let title = asText(vehicle.title);
    if (title === "") return "";

    const category = asText(vehicle.category);
    if (category !== "") {
        const prefix = `${category} `;
        if (title.toLocaleLowerCase().startsWith(prefix.toLocaleLowerCase())) {
            title = title.slice(prefix.length).trim();
        }
    }

    for (const token of [asText(vehicle.brand), asText(vehicle.model)]) {
        if (token === "") continue;
        const escaped = escapeRegExp(token);
        title = title
            .replace(
                new RegExp(`^(?:${escaped}\\s+)+${escaped}(\\s+|$)`, "iu"),
                `${token}$1`,
            )
            .replace(new RegExp(`\\b(${escaped})(\\s+\\1\\b)+`, "iu"), "$1");
    }

    return title.replace(/\s+/g, " ").trim();
};

export const vehicleDisplayName = (vehicle) => {
    const title = cleanedTitle(vehicle);
    if (title !== "") return title;

    const brand = asText(vehicle.brand);
    const model = asText(vehicle.model);
    const normalizedBrand = brand.toLocaleLowerCase();
    const normalizedModel = model.toLocaleLowerCase();
    const modelAlreadyIncludesBrand =
        normalizedBrand !== "" &&
        (normalizedModel === normalizedBrand ||
            normalizedModel.startsWith(`${normalizedBrand} `));

    return [modelAlreadyIncludesBrand ? "" : brand, model].filter(Boolean).join(" ");
};
