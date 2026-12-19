import { useI18n } from "@/composables/useI18n";

const ENUM_KEYS = {
    condition: {
        new: "condition_new",
        used: "condition_used",
    },
    status: {
        available: "status_available",
        booked: "status_booked",
        sold: "status_sold",
    },
    documents: {
        available: "documents_available",
        pending: "documents_pending",
        not_available: "documents_not_available",
        unavailable: "documents_not_available",
    },
};

const normalizeKey = (value) =>
    String(value ?? "")
        .trim()
        .toLowerCase()
        .replace(/[\s-]+/g, "_");

export function useVehicleDisplay() {
    const { t } = useI18n();

    const localizedValue = (value, group) => {
        if (value === null || value === undefined || value === "") {
            return "";
        }

        const key = ENUM_KEYS[group]?.[normalizeKey(value)];

        return key ? t(`site.vehicles.${key}`) : String(value);
    };

    const priceLabel = (price, note) => {
        if (price !== null && price !== undefined && price !== "") {
            const cleaned = String(price).replace(/,/g, "").trim();
            const number = Number(cleaned);

            if (Number.isFinite(number) && number > 0) {
                return `PKR ${number.toLocaleString("en-PK")}`;
            }

            if (cleaned !== "" && !Number.isFinite(number)) {
                return cleaned;
            }

            if (Number.isFinite(number) && number === 0) {
                return note && String(note).trim()
                    ? String(note).trim()
                    : t("site.vehicles.ask_for_price");
            }
        }

        return note && String(note).trim()
            ? String(note).trim()
            : t("site.vehicles.ask_for_price");
    };

    const vehicleSpecs = (vehicle) => [
        { label: t("site.vehicles.year"), value: vehicle.year },
        {
            label: t("site.vehicles.condition"),
            value: localizedValue(vehicle.condition, "condition"),
        },
        { label: t("site.vehicles.colour"), value: vehicle.color },
        {
            label: t("site.vehicles.registration_city"),
            value: vehicle.city,
        },
    ];

    return {
        t,
        localizedValue,
        priceLabel,
        vehicleSpecs,
    };
}
