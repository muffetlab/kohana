<?php

namespace Kohana;

use Kohana\Session\Exception as SessionException;

/**
 * Base session class.
 *
 * @package    Kohana
 * @category   Session
 * @author     Kohana Team
 * @copyright  (c) 2008-2012 Kohana Team
 * @license    https://kohana.top/license
 */
abstract class Session
{
    /**
     * @var  string  default session adapter
     */
    public static $default = 'native';

    /**
     * @var  array  session instances
     */
    public static $instances = [];

    /**
     * @var  array  Driver name (lowercase) => driver class FQCN
     */
    protected static $drivers = [
        'native' => Session\Native::class,
        'cookie' => Session\Cookie::class,
    ];

    /**
     * Creates a singleton session of the given type. Some session types
     * (native, database) also support restarting a session by passing a
     * session id as the second parameter.
     *
     *     $session = \Kohana\Session::instance();
     *
     * [!!] [Kohana/Session::write] will automatically be called when the request ends.
     *
     * @param string|null $type Type of session (native, cookie, etc.)
     * @param string|null $id Session identifier
     * @return  Session
     * @throws Exception
     * @uses    Kohana::$config
     */
    public static function instance(string $type = null, string $id = null): Session
    {
        if ($type === null) {
            // Use the default type
            $type = Session::$default;
        }

        if (!isset(Session::$instances[$type])) {
            // Load the configuration for this type
            $config = Kohana::$config->load('session')->get($type);

            // Set the session class name (explicit map, no ucfirst fallback)
            $driver = strtolower($type);
            if (!isset(Session::$drivers[$driver])) {
                throw new \Kohana\Exception(
                    'Unknown session driver ":driver" for :class; registered drivers: :drivers',
                    [':driver' => $type, ':class' => Session::class, ':drivers' => implode(', ', array_keys(Session::$drivers))]
                );
            }
            $class = Session::$drivers[$driver];

            // Create a new session instance
            Session::$instances[$type] = $session = new $class($config, $id);

            // Write the session at shutdown
            register_shutdown_function([$session, 'write']);
        }

        return Session::$instances[$type];
    }

    /**
     * @var  string  cookie name
     */
    protected $_name = 'session';

    /**
     * @var  int  cookie lifetime
     */
    protected $_lifetime = 0;

    /**
     * @var  bool  encrypt session data?
     */
    protected $_encrypted = false;

    /**
     * @var  array  session data
     */
    protected $_data = [];

    /**
     * @var  bool  session destroyed?
     */
    protected $_destroyed = false;

    /**
     * Overloads the name, lifetime, and encrypted session settings.
     *
     * [!!] Sessions can only be created using the [Kohana/Session::instance] method.
     *
     * @param array|null $config configuration
     * @param string|null $id session id
     * @throws SessionException
     * @uses    Session::read
     */
    public function __construct(array $config = null, string $id = null)
    {
        if (isset($config['name'])) {
            // Cookie name to store the session id in
            $this->_name = (string) $config['name'];
        }

        if (isset($config['lifetime'])) {
            // Cookie lifetime
            $this->_lifetime = (int) $config['lifetime'];
        }

        if (isset($config['encrypted'])) {
            if ($config['encrypted'] === true) {
                // Use the default Encrypt instance
                $config['encrypted'] = 'default';
            }

            // Enable or disable encryption of data
            $this->_encrypted = $config['encrypted'];
        }

        // Load the session
        $this->read($id);
    }

    /**
     * Session object is rendered to a serialized string. If encryption is
     * enabled, the session will be encrypted. If not, the output string will
     * be encoded.
     *
     *     echo $session;
     *
     * @return  string
     * @throws Exception
     * @uses    Encrypt::encode
     */
    public function __toString()
    {
        // Serialize the data array
        $data = $this->_serialize($this->_data);

        if ($this->_encrypted) {
            // Encrypt the data using the default key
            $data = Encrypt::instance($this->_encrypted)->encode($data);
        } else {
            // Encode the data
            $data = $this->_encode($data);
        }

        return $data;
    }

    /**
     * Returns the current session array. The returned array can also be
     * assigned by reference.
     *
     *     // Get a copy of the current session data
     *     $data = $session->as_array();
     *
     *     // Assign by reference for modification
     *     $data =& $session->as_array();
     *
     * @return  array
     */
    public function & as_array(): array
    {
        return $this->_data;
    }

    /**
     * Get the current session id, if the session supports it.
     *
     *     $id = $session->id();
     *
     * [!!] Not all session types have ids.
     *
     * @return  string
     * @since   3.0.8
     */
    public function id(): ?string
    {
        return null;
    }

    /**
     * Get the current session cookie name.
     *
     *     $name = $session->name();
     *
     * @return  string
     * @since   3.0.8
     */
    public function name(): string
    {
        return $this->_name;
    }

    /**
     * Get a variable from the session array.
     *
     *     $foo = $session->get('foo');
     *
     * @param string $key Variable name
     * @param   mixed   $default    default value to return
     * @return  mixed
     */
    public function get(string $key, $default = null)
    {
        return array_key_exists($key, $this->_data) ? $this->_data[$key] : $default;
    }

    /**
     * Get and delete a variable from the session array.
     *
     *     $bar = $session->get_once('bar');
     *
     * @param string $key Variable name
     * @param   mixed   $default    default value to return
     * @return  mixed
     */
    public function get_once(string $key, $default = null)
    {
        $value = $this->get($key, $default);

        unset($this->_data[$key]);

        return $value;
    }

    /**
     * Set a variable in the session array.
     *
     *     $session->set('foo', 'bar');
     *
     * @param string $key Variable name
     * @param   mixed   $value  value
     * @return  $this
     */
    public function set(string $key, $value): Session
    {
        $this->_data[$key] = $value;

        return $this;
    }

    /**
     * Set a variable by reference.
     *
     *     $session->bind('foo', $foo);
     *
     * @param string $key Variable name
     * @param   mixed   $value  referenced value
     * @return  $this
     */
    public function bind(string $key, &$value): Session
    {
        $this->_data[$key] = &$value;

        return $this;
    }

    /**
     * Removes a variable in the session array.
     *
     *     $session->delete('foo');
     *
     * @param string ...$keys variable name
     * @return  $this
     */
    public function delete(...$keys): Session
    {
        foreach ($keys as $key) {
            unset($this->_data[$key]);
        }

        return $this;
    }

    /**
     * Loads existing session data.
     *
     *     $session->read();
     *
     * @param string|null $id Session ID
     * @return  void
     * @throws SessionException
     */
    public function read(string $id = null)
    {
        try {
            if (is_string($data = $this->_read($id))) {
                if ($this->_encrypted) {
                    // Decrypt the data using the default key
                    $data = Encrypt::instance($this->_encrypted)->decode($data);
                } else {
                    // Decode the data
                    $data = $this->_decode($data);
                }

                // Unserialize the data
                $data = $this->_unserialize($data);
            }
        } catch (\Exception $e) {
            // Error reading the session, usually a corrupt session.
            throw new Session\Exception('Error reading session data.', null, Session\Exception::SESSION_CORRUPT);
        }

        if (is_array($data)) {
            // Load the data locally
            $this->_data = $data;
        }
    }

    /**
     * Generates a new session id and returns it.
     *
     *     $id = $session->regenerate();
     *
     * @return  string
     */
    public function regenerate(): string
    {
        return $this->_regenerate();
    }

    /**
     * Sets the last_active timestamp and saves the session.
     *
     *     $session->write();
     *
     * [!!] Any errors that occur during session writing will be logged,
     * but not displayed, because sessions are written after output has
     * been sent.
     *
     * @return  bool
     * @uses    Kohana::$log
     */
    public function write(): bool
    {
        if (headers_sent() || $this->_destroyed) {
            // Session cannot be written when the headers are sent or when
            // the session has been destroyed
            return false;
        }

        // Set the last active timestamp
        $this->_data['last_active'] = time();

        try {
            return $this->_write();
        } catch (\Exception $e) {
            // Log & ignore all errors when a write fails
            Kohana::$log->add(Log::ERROR, Exception::text($e))->write();

            return false;
        }
    }

    /**
     * Completely destroy the current session.
     *
     *     $success = $session->destroy();
     *
     * @return bool
     */
    public function destroy(): bool
    {
        if ($this->_destroyed === false) {
            if ($this->_destroyed = $this->_destroy()) {
                // The session has been destroyed, clear all data
                $this->_data = [];
            }
        }

        return $this->_destroyed;
    }

    /**
     * Restart the session.
     *
     *     $success = $session->restart();
     *
     * @return bool
     */
    public function restart(): bool
    {
        if ($this->_destroyed === false) {
            // Wipe out the current session.
            $this->destroy();
        }

        // Allow the new session to be saved
        $this->_destroyed = false;

        return $this->_restart();
    }

    /**
     * Serializes the session data.
     *
     * @param array $data Data
     * @return  string
     */
    protected function _serialize(array $data): string
    {
        return serialize($data);
    }

    /**
     * Unserializes the session data.
     *
     * @param string $data Data
     * @return  array
     */
    protected function _unserialize(string $data): array
    {
        return unserialize($data);
    }

    /**
     * Encodes the session data using [base64_encode].
     *
     * @param string $data Data
     * @return  string
     */
    protected function _encode(string $data): string
    {
        return base64_encode($data);
    }

    /**
     * Decodes the session data using [base64_decode].
     *
     * @param string $data Data
     * @return  string
     */
    protected function _decode(string $data): string
    {
        return base64_decode($data);
    }

    /**
     * Loads the raw session data string and returns it.
     *
     * @param string|null $id Session ID
     * @return string|array
     */
    abstract protected function _read(string $id = null);
    /**
     * Generate a new session id and return it.
     *
     * @return string|null
     */
    abstract protected function _regenerate(): ?string;
    /**
     * Writes the current session.
     *
     * @return bool
     */
    abstract protected function _write(): bool;
    /**
     * Destroys the current session.
     *
     * @return bool
     */
    abstract protected function _destroy(): bool;
    /**
     * Restarts the current session.
     *
     * @return bool
     */
    abstract protected function _restart(): bool;
}
