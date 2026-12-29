import { defineStore } from 'pinia';

export const useUiStore = defineStore('ui', {
  state: () => ({ mobileNavigationOpen: false }),
  actions: {
    toggleNavigation() {
      this.mobileNavigationOpen = !this.mobileNavigationOpen;
    },
    closeNavigation() {
      this.mobileNavigationOpen = false;
    },
  },
});
