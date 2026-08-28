export interface IReviews {
  id: number;
  product_code?: number | string;
  code?: string;
  rating: number;
  review: string;
  status: number;
  title?: string;
  username?: string;
  user_id?: number;
  created_at?: number | string;
  del_flg?: number;
  product?: {
    id?: number;
    code?: string;
    title?: string;
  };
  data?: any;
}
