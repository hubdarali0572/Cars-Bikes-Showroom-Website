export const plainText = (value = "") => {
    const parsed = new DOMParser().parseFromString(String(value), "text/html");
    return (parsed.body.textContent || "").replace(/\s+/g, " ").trim();
};
