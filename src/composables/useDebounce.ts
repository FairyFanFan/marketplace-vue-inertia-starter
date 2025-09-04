export function useDebounce<T extends (...args: any[]) => void>(fn: T, delay = 300) {
  let timer: number | undefined;
  const debounced = (...args: Parameters<T>) => {
    if (timer) clearTimeout(timer);
    // @ts-expect-error setTimeout typings in DOM lib return number in browser
    timer = setTimeout(() => fn(...args), delay);
  };
  const cancel = () => timer && clearTimeout(timer);
  return { debounced, cancel } as const;
} 