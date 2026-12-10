<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from "vue";
import Editor from "@toast-ui/editor";
import "@toast-ui/editor/dist/toastui-editor.css";

const props = defineProps({
    modelValue: { type: String, default: "" },
    id: { type: String, default: undefined },
    placeholder: { type: String, default: "" },
    minHeight: { type: String, default: "10rem" },
});

const emit = defineEmits(["update:modelValue"]);
const editorElement = ref(null);
let editor;

onMounted(() => {
    if (props.id) editorElement.value.id = props.id;

    editor = new Editor({
        el: editorElement.value,
        height: "240px",
        initialValue: props.modelValue || "",
        initialEditType: "wysiwyg",
    });

    editor.on("change", () => emit("update:modelValue", editor.getHTML()));
});

watch(() => props.modelValue, (value) => {
    if (editor && value !== editor.getHTML()) editor.setHTML(value || "");
});

onBeforeUnmount(() => {
    editor?.destroy();
    editor = undefined;
});
</script>

<template>
    <div ref="editorElement" />
</template>
