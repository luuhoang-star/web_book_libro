import { createSlice, createAsyncThunk } from "@reduxjs/toolkit";
import axiosInstance from "../../utils/axiosInstance";
import { IUser } from "../../interfaces/User";

export interface LoginPayload {
  email: string;
  password: string;
  loginType: "client" | "admin" | "sadmin" | string;
}

export interface AuthState {
  user: IUser | null;
  token: string | null;
  loading: boolean;
  error: string | null;
}

const initialState: AuthState = {
  user: null,
  token: localStorage.getItem("token") || null,
  loading: false,
  error: null,
};

// Lấy thông tin user đăng nhập từ token (API /me)
export const fetchUser = createAsyncThunk("auth/fetchUser", async () => {
  const response = await axiosInstance.get("/me");
  return response.data.user;
});

// Đăng nhập
export const login = createAsyncThunk(
  "auth/login",
  async (credentials: LoginPayload, { dispatch, rejectWithValue }) => {
    try {
      const response = await axiosInstance.post("/login", credentials);
      if (response.data.token) {
        localStorage.setItem("token", response.data.token);
      }
      dispatch(fetchUser());
      return response.data;
    } catch (error: any) {
      return rejectWithValue(
        error.response?.data?.message || "Đăng nhập thất bại"
      );
    }
  }
);

// Cập nhật thông tin người dùng
export const updateUser = createAsyncThunk(
  "auth/updateUser",
  async (userData: Partial<IUser>, { rejectWithValue }) => {
    try {
      const response = await axiosInstance.put("/me", userData);
      return response.data.user;
    } catch (error: any) {
      return rejectWithValue(
        error.response?.data?.message || "Cập nhật thất bại"
      );
    }
  }
);

export const updatePassword = createAsyncThunk(
  "auth/updatePassword",
  async (
    {
      currentPassword,
      newPassword,
      newPasswordConfirmation,
    }: {
      currentPassword: string;
      newPassword: string;
      newPasswordConfirmation: string;
    },
    { rejectWithValue }
  ) => {
    try {
      const response = await axiosInstance.put("/change-password", {
        old_password: currentPassword,
        new_password: newPassword,
        confirm_new_password: newPasswordConfirmation,
      });
      return response.data;
    } catch (err: any) {
      const message = err.response?.data?.message || "Đổi mật khẩu thất bại. Vui lòng thử lại.";
      return rejectWithValue(message);
    }
  }
);

export const updateAvatar = createAsyncThunk(
  "auth/updateAvatar",
  async (formData: FormData, { rejectWithValue }) => {
    try {
      formData.append("_method", "PUT");
      const response = await axiosInstance.post("/update-profile", formData, {
        headers: {
          "Content-Type": "multipart/form-data",
        },
      });
      return response.data;
    } catch (err) {
      return rejectWithValue("Cập nhật avatar thất bại.");
    }
  }
);

axiosInstance.interceptors.request.use((config) => {
  const token = localStorage.getItem("token");
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

const authSlice = createSlice({
  name: "auth",
  initialState,
  reducers: {
    setUser: (state, action) => {
      state.user = action.payload;
    },
    logout: (state) => {
      state.user = null;
      state.token = null;
      localStorage.removeItem("token");
    },
  },
  extraReducers: (builder) => {
    builder
      // Xử lý login
      .addCase(login.pending, (state) => {
        state.loading = true;
        state.error = null;
      })
      .addCase(login.fulfilled, (state, action) => {
        state.loading = false;
        state.token = action.payload.token;
        state.user = action.payload.user;
      })
      .addCase(login.rejected, (state, action) => {
        state.loading = false;
        state.error = (action.payload as string) || "Đăng nhập thất bại";
      })
      // Xử lý fetchUser
      .addCase(fetchUser.fulfilled, (state, action) => {
        state.user = action.payload;
      })
      .addCase(fetchUser.rejected, (state) => {
        state.user = null;
      })
      // Xử lý updateUser
      .addCase(updateUser.pending, (state) => {
        state.loading = true;
      })
      .addCase(updateUser.fulfilled, (state, action) => {
        state.loading = false;
        state.user = action.payload;
      })
      .addCase(updateUser.rejected, (state, action) => {
        state.loading = false;
        state.error = (action.payload as string) || "Cập nhật người dùng thất bại";
      })
      // Xử lý updateAvatar
      .addCase(updateAvatar.pending, (state) => {
        state.loading = true;
      })
      .addCase(updateAvatar.fulfilled, (state, action) => {
        state.loading = false;
        state.user = action.payload;
      })
      .addCase(updateAvatar.rejected, (state, action) => {
        state.loading = false;
        state.error = (action.payload as string) || "Cập nhật avatar thất bại.";
      });
  },
});

export const { setUser, logout } = authSlice.actions;
export default authSlice.reducer;
