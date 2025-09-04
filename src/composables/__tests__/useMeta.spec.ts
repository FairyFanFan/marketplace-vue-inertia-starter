import { defineComponent, h, nextTick } from 'vue';
import { mount } from '@vue/test-utils';
import { useMeta } from '../useMeta';

const Comp = defineComponent({
  setup() {
    useMeta({ title: 'Test Title', description: 'Test Description' });
    return () => h('div');
  },
});

describe('useMeta', () => {
  it('sets document title and description', async () => {
    const wrapper = mount(Comp);
    await nextTick();
    expect(document.title).toBe('Test Title');
    const meta = document.querySelector('meta[name="description"]');
    expect(meta?.getAttribute('content')).toBe('Test Description');
    wrapper.unmount();
  });
}); 