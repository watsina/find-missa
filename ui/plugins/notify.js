import { reactive } from 'vue';
import { errorMessage } from '@/utils/errorMessage';

/**
 * Short messages at the bottom of the screen, and questions to confirm.
 * GlobalNotifications.vue and GlobalConfirmationDialog.vue show them.
 */
export default reactive({
  color: 'info',
  text: '',
  confirmation: null,

  show(color, text) {
    this.color = color;
    this.text = text;
  },
  success(text) {
    this.show('success', text);
  },
  error(text) {
    this.show('error', text);
  },
  errorFromResponse(error) {
    this.error(errorMessage(error));
  },
  close() {
    this.text = '';
  },

  /**
   * Ask a question. Resolves to true, or to false when the user cancels.
   */
  confirm(message, { title = 'Are you sure?', button = 'Confirm' } = {}) {
    return new Promise((resolve) => {
      this.confirmation = { message, title, button, resolve };
    });
  },
  answer(isConfirmed) {
    this.confirmation?.resolve(isConfirmed);
    this.confirmation = null;
  },
});
