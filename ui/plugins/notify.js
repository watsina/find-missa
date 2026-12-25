import { reactive } from 'vue';

export default reactive({
  color: 'info',
  text: '',
  props: {},
  confirmation: {},
  timeoutId: null,

  close() {
    this.text = null;
    clearTimeout(this.timeoutId);
  },
  show(color, text, props = {}) {
    this.color = color;
    this.text = text;
    this.props = props || {};

    if (props.autoClose === false) {
      return;
    }

    this.timeoutId = setTimeout(() => {
      this.text = null;
    }, 90000);
  },
  success(...args) {
    this.show('success', ...args);
  },
  errorFromResponse(error, defaultError = 'Something went wrong') {
    this.show('error', error?.response?.data?.message || error?.message || defaultError);
  },
  error(...args) {
    this.show('error', ...args);
  },
  warning(...args) {
    this.show('warning', ...args);
  },
  info(...args) {
    this.show('info', ...args);
  },

  handleConfirm(isConfirmed) {
    this.confirmation.resolve?.(isConfirmed);
    this.confirmation = {};
  },
  /**
   * Ask a question. Resolves to true, or to false when the user cancels.
   */
  confirm(message, options = {}) {
    return new Promise((resolve) => {
      this.confirmation = { message, options, resolve };
    });
  },
});
