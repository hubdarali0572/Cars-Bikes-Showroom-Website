const asText = (value) =>
    String(
        typeof value === "object" && value !== null ? value.name ?? "" : value ?? "",
    ).trim();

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

export const vehicleDisplayName = (vehicle) =>
    vehicleNameParts(vehicle).join(" ") || vehicle.title || "";
