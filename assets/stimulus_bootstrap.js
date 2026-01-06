import { startStimulusApp } from '@symfony/stimulus-bundle';

const app = startStimulusApp();
// register any custom, 3rd party controllers here
// app.register('some_controller_name', SomeImportedController);

// Register custom controllers
import ThemeController from './controllers/theme_controller.js';
import LoadingController from './controllers/loading_controller.js';
import InventoryController from './controllers/inventory_controller.js';
import PwaController from './controllers/pwa_controller.js';
import DeleteModalController from './controllers/delete_modal_controller.js';
import MobileMenuController from './controllers/mobile_menu_controller.js';

app.register('theme', ThemeController);
app.register('loading', LoadingController);
app.register('inventory', InventoryController);
app.register('pwa', PwaController);
app.register('delete-modal', DeleteModalController);
app.register('mobile-menu', MobileMenuController);
