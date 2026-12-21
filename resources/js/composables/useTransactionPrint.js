import { nextTick, onBeforeUnmount } from "vue";

export async function printReceiptFrame(frame) {
    const frameWindow = frame?.contentWindow;
    if (!frameWindow) return;
    const document = frameWindow.document;
    await Promise.all(Array.from(document.images, (image) =>
        image.decode ? image.decode().catch(() => {}) : Promise.resolve(),
    ));
    if (document.fonts?.ready) await document.fonts.ready;
    frameWindow.focus();
    frameWindow.print();
}

export function useTransactionPrint() {
    const cleanup = () => {
        document.body.classList.remove("printing-transaction");
        window.removeEventListener("afterprint", cleanup);
    };
    const print = async () => {
        document.body.classList.add("printing-transaction");
        await nextTick();
        const logo = document.querySelector(".inline-transaction-receipt img");
        if (logo?.decode) await logo.decode().catch(() => {});
        if (document.fonts?.ready) await document.fonts.ready;
        window.addEventListener("afterprint", cleanup, { once: true });
        try {
            window.print();
        } catch (error) {
            cleanup();
            throw error;
        }
    };
    onBeforeUnmount(cleanup);
    return { print };
}
