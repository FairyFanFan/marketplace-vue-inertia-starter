import { mount } from '@vue/test-utils';
import BaseButton from '../BaseButton.vue';

describe('BaseButton', () => {
  it('renders default (primary) variant', () => {
    const wrapper = mount(BaseButton, { slots: { default: 'Click' } });
    expect(wrapper.text()).toContain('Click');
    expect(wrapper.classes().join(' ')).toMatch(/bg-blue-600/);
  });

  it('renders secondary variant', () => {
    const wrapper = mount(BaseButton, { props: { variant: 'secondary' } });
    expect(wrapper.classes().join(' ')).toMatch(/border-gray-300/);
  });

  it('respects disabled state', () => {
    const wrapper = mount(BaseButton, { props: { disabled: true } });
    expect(wrapper.attributes('disabled')).toBeDefined();
  });
}); 