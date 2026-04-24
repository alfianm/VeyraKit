import type { PaginatedCollection } from '@/types/ui';

export type MediaUploader = {
    name: string;
    email: string;
} | null;

export type MediaAssetItem = {
    id: number;
    filename: string;
    original_filename: string;
    mime_type: string | null;
    extension: string | null;
    size: number;
    kind: 'image' | 'document' | 'other';
    url: string;
    path: string;
    uploader: MediaUploader;
    created_at: string | null;
};

export type PaginatedMediaAssets = PaginatedCollection<MediaAssetItem>;

export type MediaStats = {
    total: number;
    images: number;
    documents: number;
    storage_used: number;
};
