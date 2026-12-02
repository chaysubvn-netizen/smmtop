import { ref } from "vue";
import { message as antMessage } from "ant-design-vue";

export function useAuthRequest() {
    const busy = ref(false);
    const errors = ref({});
    const message = ref("");
    const messageType = ref("error");

    const submit = async (url, data) => {
        busy.value = true;
        errors.value = {};
        message.value = "";
        try {
            const response = await window.axios.post(url, data);
            if (response.data?.message)
                antMessage.success(response.data.message);
            return response.data;
        } catch (error) {
            errors.value = error.response?.data?.errors || {};
            const content =
                error.response?.data?.message ||
                "Có lỗi xảy ra. Vui lòng thử lại.";
            message.value = content;
            messageType.value = "error";
            antMessage.error(content);
            throw error;
        } finally {
            busy.value = false;
        }
    };

    return { busy, errors, message, messageType, submit };
}
