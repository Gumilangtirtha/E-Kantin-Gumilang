# Implementation Plan - Premium Product Selection & Checkout Flow Overhaul

Overhaul the "Product Selection & Checkout Flow" with a premium UI/UX, robust architecture, and flawless Laravel integration.

## User Review Required

> [!IMPORTANT]
> I will be injecting a new route `product_checkout/{menuId}` into the `EkantinNavGraph` to facilitate the single-product checkout flow.
> I will also add a `buy_now` button (or similar) to the `MenuDetailScreen` or update the `onFoodClick` in `HomeScreen` to navigate here.

> [!WARNING]
> I will update the `CheckoutViewModel` to include comprehensive `try-catch` blocks and a dedicated `UiState` for networking feedback.

## Proposed Changes

### [Component: Networking & Models]

#### [MODIFY] [ApiService.kt](file:///C:/Users/ASUS/OneDrive/Lampiran/Documents/kelas_x_xi/TugasAkhirkelas11RPL/E-kantinGumi/app/src/main/java/com/example/ekantin/ApiService.kt)
- Ensure `BASE_URL` is correct (`10.215.235.231`).
- Ensure `submitProductOrder` endpoint is present and correct.

#### [MODIFY] [OrderPayload.kt](file:///C:/Users/ASUS/OneDrive/Lampiran/Documents/kelas_x_xi/TugasAkhirkelas11RPL/E-kantinGumi/app/src/main/java/com/example/ekantin/model/OrderPayload.kt)
- Finalize the structure for Laravel compatibility.

---

### [Component: ViewModel]

#### [MODIFY] [CheckoutViewModel.kt](file:///C:/Users/ASUS/OneDrive/Lampiran/Documents/kelas_x_xi/TugasAkhirkelas11RPL/E-kantinGumi/app/src/main/java/com/example/ekantin/viewmodel/CheckoutViewModel.kt)
- Implement robust error handling with `try-catch`.
- Add `UiState` (Loading, Success, Error) for granular UI feedback.
- Add logic to fetch product details if they aren't passed directly (via `menuId`).

---

### [Component: UI - Premium Checkout]

#### [MODIFY] [ProductCheckoutScreen.kt](file:///C:/Users/ASUS/OneDrive/Lampiran/Documents/kelas_x_xi/TugasAkhirkelas11RPL/E-kantinGumi/app/src/main/java/com/example/ekantin/ui/screens/checkout/ProductCheckoutScreen.kt)
- **Mastery UI**: Transition to full Material Design 3.
- **Interactive Animations**: `animateColorAsState` for selection states, `animateContentSize` for expandables.
- **Visual Hierarchy**: Enhanced typography, premium shapes (`16.dp`), and subtle elevations.
- **Sticky Bottom Bar**: Floating effect with top shadow.
- **Error Handling UI**: Clear messages for server/network failures.

---

### [Component: Navigation]

#### [MODIFY] [EkantinNavGraph.kt](file:///C:/Users/ASUS/OneDrive/Lampiran/Documents/kelas_x_xi/TugasAkhirkelas11RPL/E-kantinGumi/app/src/main/java/com/example/ekantin/ui/navigation/EkantinNavGraph.kt)
- Add `PRODUCT_CHECKOUT` route.
- Implement the composable entry point for `ProductCheckoutScreen`.

---

## Verification Plan

### Automated Tests
- None requested, manual verification prioritized.

### Manual Verification
1. **Connectivity**: Confirm app reaches Laravel at `10.215.235.231`.
2. **UX**: Verify selection animations and expandable lists feel "premium".
3. **Resilience**: Turn off the local server and verify the UI shows "Gagal terhubung ke server" instead of crashing.
4. **Payload**: Verify the JSON sent to Retrofit matches the requested fields.
