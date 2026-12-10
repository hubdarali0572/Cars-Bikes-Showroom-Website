export function formatPublishedAt(value) {
    if (!value) {
        return "—";
    }

    const formattedValue = String(value).match(
        /^(\d{4}-\d{2}-\d{2})[T ](\d{2}):(\d{2})(?::\d{2})?$/,
    );

    if (!formattedValue) {
        return String(value);
    }

    const [, date, hourText, minute] = formattedValue;
    const hour = Number(hourText);

    if (hour > 23 || Number(minute) > 59) {
        return String(value);
    }

    const period = hour >= 12 ? "PM" : "AM";
    const twelveHour = hour % 12 || 12;

    return `${date} ${String(twelveHour).padStart(2, "0")}:${minute} ${period}`;
}
