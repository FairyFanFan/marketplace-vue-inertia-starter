import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import apiClient from '@/api/client';

interface Product {
  id: number;
  tenant_id: number;
  name: string;
  description?: string;
  price: number;
  inventory: number;
  sku?: string;
  images?: string[];
  attributes?: any;
  status: 'active' | 'inactive' | 'draft';
  created_at: string;
  updated_at: string;
}

interface ProductFilters {
  search?: string;
  status?: string;
  min_price?: number;
  max_price?: number;
  sort_by?: string;
  sort_order?: 'asc' | 'desc';
  page?: number;
  per_page?: number;
}

export const useProductsStore = defineStore('products', () => {
  const products = ref<Product[]>([]);
  const currentProduct = ref<Product | null>(null);
  const loading = ref(false);
  const pagination = ref({
    current_page: 1,
    last_page: 1,
    per_page: 15,
    total: 0,
  });

  const activeProducts = computed(() => 
    products.value.filter(p => p.status === 'active')
  );

  const draftProducts = computed(() => 
    products.value.filter(p => p.status === 'draft')
  );

  const fetchProducts = async (filters: ProductFilters = {}) => {
    loading.value = true;
    try {
      const response = await apiClient.get('/admin/products', { params: filters });
      products.value = response.data.data;
      pagination.value = response.data.pagination;
      return response.data;
    } catch (error) {
      throw error;
    } finally {
      loading.value = false;
    }
  };

  const fetchProduct = async (id: number) => {
    loading.value = true;
    try {
      const response = await apiClient.get(`/admin/products/${id}`);
      currentProduct.value = response.data.data;
      return response.data;
    } catch (error) {
      throw error;
    } finally {
      loading.value = false;
    }
  };

  const createProduct = async (productData: Partial<Product>) => {
    loading.value = true;
    try {
      const response = await apiClient.post('/admin/products', productData);
      products.value.unshift(response.data.data);
      return response.data;
    } catch (error) {
      throw error;
    } finally {
      loading.value = false;
    }
  };

  const updateProduct = async (id: number, productData: Partial<Product>) => {
    loading.value = true;
    try {
      const response = await apiClient.put(`/admin/products/${id}`, productData);
      const index = products.value.findIndex(p => p.id === id);
      if (index !== -1) {
        products.value[index] = response.data.data;
      }
      if (currentProduct.value?.id === id) {
        currentProduct.value = response.data.data;
      }
      return response.data;
    } catch (error) {
      throw error;
    } finally {
      loading.value = false;
    }
  };

  const deleteProduct = async (id: number) => {
    loading.value = true;
    try {
      await apiClient.delete(`/admin/products/${id}`);
      products.value = products.value.filter(p => p.id !== id);
      if (currentProduct.value?.id === id) {
        currentProduct.value = null;
      }
    } catch (error) {
      throw error;
    } finally {
      loading.value = false;
    }
  };

  const activateProduct = async (id: number) => {
    loading.value = true;
    try {
      const response = await apiClient.post(`/admin/products/${id}/activate`);
      const index = products.value.findIndex(p => p.id === id);
      if (index !== -1) {
        products.value[index] = response.data.data;
      }
      return response.data;
    } catch (error) {
      throw error;
    } finally {
      loading.value = false;
    }
  };

  const deactivateProduct = async (id: number) => {
    loading.value = true;
    try {
      const response = await apiClient.post(`/admin/products/${id}/deactivate`);
      const index = products.value.findIndex(p => p.id === id);
      if (index !== -1) {
        products.value[index] = response.data.data;
      }
      return response.data;
    } catch (error) {
      throw error;
    } finally {
      loading.value = false;
    }
  };

  const uploadImage = async (id: number, imageFile: File) => {
    loading.value = true;
    try {
      const formData = new FormData();
      formData.append('image', imageFile);

      const response = await apiClient.post(`/admin/products/${id}/upload-image`, formData, {
        headers: {
          'Content-Type': 'multipart/form-data',
        },
      });

      // Update product images
      const index = products.value.findIndex(p => p.id === id);
      if (index !== -1) {
        products.value[index].images = response.data.images;
      }
      if (currentProduct.value?.id === id) {
        currentProduct.value.images = response.data.images;
      }

      return response.data;
    } catch (error) {
      throw error;
    } finally {
      loading.value = false;
    }
  };

  const removeImage = async (id: number, imagePath: string) => {
    loading.value = true;
    try {
      const response = await apiClient.post(`/admin/products/${id}/remove-image`, {
        image_path: imagePath,
      });

      // Update product images
      const index = products.value.findIndex(p => p.id === id);
      if (index !== -1) {
        products.value[index].images = response.data.images;
      }
      if (currentProduct.value?.id === id) {
        currentProduct.value.images = response.data.images;
      }

      return response.data;
    } catch (error) {
      throw error;
    } finally {
      loading.value = false;
    }
  };

  return {
    products,
    currentProduct,
    loading,
    pagination,
    activeProducts,
    draftProducts,
    fetchProducts,
    fetchProduct,
    createProduct,
    updateProduct,
    deleteProduct,
    activateProduct,
    deactivateProduct,
    uploadImage,
    removeImage,
  };
});
