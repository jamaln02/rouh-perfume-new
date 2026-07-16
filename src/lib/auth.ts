const tokenKey = "rouh_auth_token";

export const getAuthToken = () => window.localStorage.getItem(tokenKey);

export const withAuthHeaders = (headers: Record<string, string> = {}) => {
  const token = getAuthToken();

  if (!token) {
    return headers;
  }

  return {
    ...headers,
    Authorization: `Bearer ${token}`,
  };
};
