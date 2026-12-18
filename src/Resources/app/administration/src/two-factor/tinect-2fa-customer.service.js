const { ApiService } = Shopware.Classes;

/**
 * Customer 2FA in the administration. The 2FA of administration users stays in shopware6-two-factor-auth.
 */
export default class TinectLogin2faService extends ApiService {
    constructor(httpClient, loginService, apiEndpoint = '_action/tinect-2fa') {
        super(httpClient, loginService, apiEndpoint);
    }

    getCustomerStatus(customerId) {
        return this.sendRequest('get', `customer/${customerId}/status`);
    }

    removeCustomerSecret(customerId) {
        return this.sendRequest('delete', `customer/${customerId}/secret`);
    }

    removeCustomerTrustedDevices(customerId) {
        return this.sendRequest(
            'delete',
            `customer/${customerId}/trusted-devices`
        );
    }

    getDashboard(path, params = {}) {
        return this.httpClient
            .get(`${this.getApiBasePath()}/dashboard/${path}`, {
                params: Object.fromEntries(
                    Object.entries(params).filter(
                        ([, value]) => value !== null && value !== undefined
                    )
                ),
                headers: this.getBasicHeaders(),
            })
            .then((response) => ApiService.handleResponse(response));
    }

    sendRequest(method, path, data = undefined) {
        return this.httpClient
            .request({
                method,
                url: `${this.getApiBasePath()}/${path}`,
                data,
                headers: this.getBasicHeaders(),
            })
            .then((response) => {
                return ApiService.handleResponse(response);
            });
    }
}
